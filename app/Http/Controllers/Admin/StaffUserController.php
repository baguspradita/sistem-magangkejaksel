<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.staff.filters';

    /**
     * Tampilkan antarmuka manajemen pengguna staf internal & RBAC (Layar 16 Mockup).
     */
    public function index(Request $request): View
    {
        $staffBaseQuery = User::whereIn('role', User::ADMIN_ROLES);
        $query = (clone $staffBaseQuery)->latest()->latest('id');

        $rawSearch = $request->session()->has(self::FILTER_SESSION_KEY)
            ? ((array) $request->session()->get(self::FILTER_SESSION_KEY, []))['search'] ?? ''
            : $request->query('search', '');
        $search = is_scalar($rawSearch) ? trim((string) $rawSearch) : '';

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $staffUsers = $query->paginate(12);

        $staffStats = (clone $staffBaseQuery)
            ->selectRaw('
                COUNT(*) AS total_staff,
                COALESCE(SUM(CASE WHEN role = ? THEN 1 ELSE 0 END), 0) AS total_super_admin,
                COALESCE(SUM(CASE WHEN role = ? THEN 1 ELSE 0 END), 0) AS total_admin,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS total_active,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS total_inactive,
                COALESCE(SUM(CASE WHEN must_change_password = 1 THEN 1 ELSE 0 END), 0) AS must_change_password_count
            ', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])
            ->toBase()
            ->first();

        $metrics = [
            'total_staff' => (int) ($staffStats->total_staff ?? 0),
            'total_super_admin' => (int) ($staffStats->total_super_admin ?? 0),
            'total_admin' => (int) ($staffStats->total_admin ?? 0),
            'total_active' => (int) ($staffStats->total_active ?? 0),
            'total_inactive' => (int) ($staffStats->total_inactive ?? 0),
            'must_change_password_count' => (int) ($staffStats->must_change_password_count ?? 0),
        ];

        $activeFilters = ['search' => $search];

        return view('admin.staff.index', compact('staffUsers', 'metrics', 'activeFilters'));
    }

    /**
     * Simpan filter pencarian staf ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $rawSearch = $request->input('search', '');
        $search = is_scalar($rawSearch) ? trim((string) $rawSearch) : '';

        $request->session()->put(self::FILTER_SESSION_KEY, ['search' => $search]);

        return redirect()->route('admin.staff.index');
    }

    /**
     * Reset filter pencarian staf.
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        $request->session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.staff.index');
    }

    /**
     * Daftarkan akun staf baru dengan penandaan wajib ganti password (FR-1.2 & FR-1.3).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['nullable', Rule::in(User::ADMIN_ROLES)],
            'phone_number' => ['nullable', 'string', 'max:15', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama lengkap staf wajib diisi.',
            'email.required' => 'Email kedinasan wajib diisi.',
            'email.unique' => 'Alamat email ini sudah terdaftar pada sistem.',
            'role.in' => 'Role hak akses tidak valid.',
            'phone_number.max' => 'Nomor WhatsApp maksimal 15 karakter.',
            'phone_number.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'password.min' => 'Password awal minimal terdiri dari 8 karakter.',
        ]);

        $selectedRole = $validated['role'] ?? User::ROLE_ADMIN;

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $selectedRole,
            'phone_number' => $validated['phone_number'] ?? null,
            'password' => Hash::make($validated['password']),
            'must_change_password' => true,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $roleLabel = $user->isSuperAdmin() ? 'Super Admin' : 'Admin';

        return redirect()->route('admin.staff.index')
            ->with('success', "Akun staf '{$user->name}' berhasil dibuat dengan role {$roleLabel}. Wajib ganti password saat login pertama.");
    }

    /**
     * Perbarui role hak akses staf internal (admin <-> super_admin).
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 403, 'Hanya akun staf internal yang dapat diubah rolenya.');

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ADMIN_ROLES)],
        ], [
            'role.required' => 'Role hak akses wajib dipilih.',
            'role.in' => 'Role hak akses tidak valid.',
        ]);

        $newRole = $validated['role'];

        if (Auth::id() === $user->id && $newRole !== User::ROLE_SUPER_ADMIN) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        $blockedLastSuperAdmin = false;
        $unchanged = false;

        DB::transaction(function () use (&$user, $newRole, &$blockedLastSuperAdmin, &$unchanged): void {
            $this->lockActiveSuperAdmins();
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isSuperAdmin() && $newRole !== User::ROLE_SUPER_ADMIN && ! $this->hasOtherActiveSuperAdmin($lockedUser)) {
                $blockedLastSuperAdmin = true;

                return;
            }

            if ($lockedUser->role === $newRole) {
                $unchanged = true;
                $user = $lockedUser;

                return;
            }

            $lockedUser->role = $newRole;
            $lockedUser->save();
            $user = $lockedUser;
        });

        if ($blockedLastSuperAdmin) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Tidak dapat menurunkan role Super Admin aktif terakhir.');
        }

        if ($unchanged) {
            return redirect()->route('admin.staff.index')
                ->with('success', "Role akun staf '{$user->name}' tetap tidak berubah.");
        }

        $roleLabel = $user->isSuperAdmin() ? 'Super Admin' : 'Admin';

        return redirect()->route('admin.staff.index')
            ->with('success', "Role akun staf '{$user->name}' berhasil diperbarui menjadi {$roleLabel}.");
    }

    /**
     * Aktifkan atau nonaktifkan akun staf internal.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 403, 'Hanya akun staf internal yang dapat diubah statusnya.');

        if (Auth::id() === $user->id) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif digunakan.');
        }

        $blockedLastSuperAdmin = false;

        DB::transaction(function () use (&$user, &$blockedLastSuperAdmin): void {
            $this->lockActiveSuperAdmins();
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isSuperAdmin() && $lockedUser->is_active && ! $this->hasOtherActiveSuperAdmin($lockedUser)) {
                $blockedLastSuperAdmin = true;

                return;
            }

            $lockedUser->is_active = ! $lockedUser->is_active;
            if (! $lockedUser->is_active) {
                $lockedUser->setRememberToken(null);
            }
            $lockedUser->save();

            if (! $lockedUser->is_active) {
                $this->invalidateUserSessions($lockedUser->id);
            }

            $user = $lockedUser;
        });

        if ($blockedLastSuperAdmin) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Tidak dapat menonaktifkan Super Admin aktif terakhir.');
        }

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.staff.index')
            ->with('success', "Status akun staf '{$user->name}' berhasil {$statusText}.");
    }

    /**
     * Reset password staf ke password sementara acak (sekali tampil) dan aktifkan flag wajib ganti password.
     */
    public function resetPassword(User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 403, 'Hanya akun staf internal yang dapat direset passwordnya.');

        if (Auth::id() === $user->id) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Anda tidak dapat mereset password akun Anda sendiri melalui menu ini. Gunakan menu Ganti Password.');
        }

        // Huruf + angka acak agar lolos aturan password dan mudah diketik/disampaikan.
        $temporaryPassword = Str::random(8).random_int(10, 99);

        $user->password = Hash::make($temporaryPassword);
        $user->must_change_password = true;
        $user->setRememberToken(null);
        $user->save();

        $this->invalidateUserSessions($user->id);

        return redirect()->route('admin.staff.index')
            ->with('success', "Password staf '{$user->name}' berhasil direset dan wajib diganti saat login pertama.")
            ->with('temp_password', ['name' => $user->name, 'password' => $temporaryPassword]);
    }

    /**
     * Hapus akses akun staf resign secara aman (soft delete + nonaktifkan + hapus sesi) tanpa menghilangkan riwayat aktivitas.
     */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 403, 'Akun non-staf tidak dapat dihapus melalui manajemen pengguna staf.');

        if (Auth::id() === $user->id) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.');
        }

        if ($user->isSuperAdmin() && $user->is_active && ! $this->hasOtherActiveSuperAdmin($user)) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Tidak dapat menghapus Super Admin aktif terakhir. Minimal harus tersisa satu Super Admin aktif.');
        }

        $blockedLastSuperAdmin = false;

        DB::transaction(function () use ($user, &$blockedLastSuperAdmin): void {
            $this->lockActiveSuperAdmins();
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $lockedUser) {
                return;
            }

            if ($lockedUser->isSuperAdmin() && $lockedUser->is_active && ! $this->hasOtherActiveSuperAdmin($lockedUser)) {
                $blockedLastSuperAdmin = true;

                return;
            }

            $lockedUser->is_active = false;
            $lockedUser->setRememberToken(null);
            $lockedUser->save();

            $this->invalidateUserSessions($lockedUser->id);

            $lockedUser->delete();
        });

        if ($blockedLastSuperAdmin) {
            return redirect()->route('admin.staff.index')
                ->with('error', 'Tidak dapat menghapus Super Admin aktif terakhir. Minimal harus tersisa satu Super Admin aktif.');
        }

        return redirect()->route('admin.staff.index')
            ->with('success', "Akun staf '{$user->name}' berhasil dihapus dari akses sistem. Riwayat aktivitas dan pengajuan tetap tersimpan.");
    }

    private function lockActiveSuperAdmins(): void
    {
        User::where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->lockForUpdate()
            ->pluck('id');
    }

    private function hasOtherActiveSuperAdmin(User $excludedUser): bool
    {
        return User::where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->where('id', '!=', $excludedUser->id)
            ->exists();
    }

    private function invalidateUserSessions(int $userId): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $userId)->delete();
        }
    }
}
