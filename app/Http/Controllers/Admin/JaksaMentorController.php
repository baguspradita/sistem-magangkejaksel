<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\PlacementRotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JaksaMentorController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.jaksa_mentors.filters';

    /**
     * Tampilkan daftar master Jaksa Pembimbing beserta beban bimbingan.
     */
    public function index(Request $request): View
    {
        $sessionFilters = session(self::FILTER_SESSION_KEY, []);
        $hasSessionFilters = is_array($sessionFilters) && $sessionFilters !== [];

        $rawFilters = $hasSessionFilters
            ? $sessionFilters
            : array_intersect_key(
                $request->query(),
                array_flip(['search', 'department', 'is_active'])
            );

        $activeFilters = $this->normalizeFilters((array) $rawFilters);

        $query = JaksaMentor::withCount(['rotations as active_mentees_count' => function ($q) {
            $q->where('status', 'active');
        }]);

        if ($activeFilters['search'] !== '') {
            $search = $activeFilters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        if ($activeFilters['department'] !== '') {
            $query->whereIn('department', Department::matchingSlugs($activeFilters['department']));
        }

        if ($activeFilters['is_active'] !== '') {
            $query->where('is_active', $activeFilters['is_active'] === '1');
        }

        $jaksas = $query->orderBy('name')->paginate(12);

        $maxCap = JaksaMentor::MAX_MENTEE_CAPACITY;
        $mentorStats = JaksaMentor::query()
            ->selectRaw('
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE
                    WHEN is_active = 1 AND max_mentee_capacity > ? THEN ?
                    WHEN is_active = 1 AND max_mentee_capacity > 0 THEN max_mentee_capacity
                    ELSE 0
                END), 0) AS total_capacity
            ', [$maxCap, $maxCap])
            ->toBase()
            ->first();

        $stats = [
            'total' => (int) ($mentorStats->total ?? 0),
            'active' => (int) ($mentorStats->active ?? 0),
            'total_capacity' => (int) ($mentorStats->total_capacity ?? 0),
            'total_mentees' => PlacementRotation::whereNotNull('jaksa_id')->where('status', 'active')->count(),
        ];

        $departments = Department::activeOptionsWithFallback();

        return view('admin.placements.jaksa', compact('jaksas', 'stats', 'departments', 'activeFilters'));
    }

    /**
     * Simpan filter data Jaksa Pembimbing ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $filters = $this->normalizeFilters($request->only([
            'search',
            'department',
            'is_active',
        ]));

        session()->put(self::FILTER_SESSION_KEY, $filters);

        return redirect()->route('admin.jaksa-mentors.index');
    }

    /**
     * Hapus seluruh filter aktif Jaksa Pembimbing dari session (PRG privacy-first).
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.jaksa-mentors.index');
    }

    /**
     * Simpan data Jaksa Pembimbing baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'digits:18', 'unique:jaksa_mentors,nip'],
            'name' => ['required', 'string', 'max:255'],
            'department' => ['required', Rule::in($this->allowedDepartmentCodes())],
            'max_mentee_capacity' => ['required', 'integer', 'min:1', 'max:1'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'NIP harus terdiri dari tepat 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar untuk Jaksa lain.',
            'name.required' => 'Nama lengkap Jaksa wajib diisi.',
            'department.required' => 'Seksi / Bidang penugasan wajib dipilih.',
            'department.in' => 'Seksi yang dipilih tidak valid.',
            'max_mentee_capacity.required' => 'Kapasitas maksimal bimbingan wajib diisi.',
            'max_mentee_capacity.min' => 'Kapasitas minimal 1 anak magang.',
            'max_mentee_capacity.max' => 'Sesuai aturan, 1 Jaksa maksimal mengampu 1 anak magang.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        JaksaMentor::create($validated);

        return redirect()->route('admin.jaksa-mentors.index')
            ->with('success', "Jaksa Pembimbing {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Perbarui data Jaksa Pembimbing.
     */
    public function update(Request $request, JaksaMentor $jaksaMentor): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'digits:18', "unique:jaksa_mentors,nip,{$jaksaMentor->id}"],
            'name' => ['required', 'string', 'max:255'],
            'department' => ['required', Rule::in($this->allowedDepartmentCodes($jaksaMentor->department))],
            'max_mentee_capacity' => ['required', 'integer', 'min:1', 'max:1'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'NIP harus terdiri dari tepat 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar untuk Jaksa lain.',
            'name.required' => 'Nama lengkap Jaksa wajib diisi.',
            'department.required' => 'Seksi / Bidang penugasan wajib dipilih.',
            'department.in' => 'Seksi yang dipilih tidak valid.',
            'max_mentee_capacity.required' => 'Kapasitas maksimal bimbingan wajib diisi.',
            'max_mentee_capacity.min' => 'Kapasitas minimal 1 anak magang.',
            'max_mentee_capacity.max' => 'Sesuai aturan, 1 Jaksa maksimal mengampu 1 anak magang.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', $jaksaMentor->is_active);

        $jaksaMentor->update($validated);

        return redirect()->route('admin.jaksa-mentors.index')
            ->with('success', "Data Jaksa {$jaksaMentor->name} berhasil diperbarui.");
    }

    /**
     * Toggle status aktif Jaksa Pembimbing.
     */
    public function toggleStatus(JaksaMentor $jaksaMentor): RedirectResponse
    {
        $jaksaMentor->update([
            'is_active' => ! $jaksaMentor->is_active,
        ]);

        $statusText = $jaksaMentor->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()
            ->with('success', "Status Jaksa {$jaksaMentor->name} berhasil {$statusText}.");
    }

    /**
     * Hapus data Jaksa Pembimbing.
     */
    public function destroy(JaksaMentor $jaksaMentor): RedirectResponse
    {
        if ($jaksaMentor->activeRotations()->exists()) {
            return redirect()->back()
                ->with('error', "Jaksa {$jaksaMentor->name} masih memiliki bimbingan mahasiswa aktif dan tidak dapat dihapus.");
        }

        $name = $jaksaMentor->name;
        $jaksaMentor->delete();

        return redirect()->route('admin.jaksa-mentors.index')
            ->with('success', "Jaksa Pembimbing {$name} berhasil dihapus.");
    }

    /**
     * Daftar kode bidang yang valid untuk Jaksa Pembimbing.
     *
     * @return array<int, string>
     */
    protected function allowedDepartmentCodes(?string $currentDepartment = null): array
    {
        $codes = Schema::hasTable('departments')
            ? Department::active()->pluck('slug')->all()
            : [];

        if (empty($codes)) {
            $codes = array_keys(JaksaMentor::DEPARTMENTS);
        }

        $codes = Department::expandSlugAliases($codes);

        if (filled($currentDepartment)) {
            $codes[] = $currentDepartment;
        }

        return array_values(array_unique($codes));
    }

    /**
     * Normalisasikan struktur parameter filter data Jaksa Pembimbing.
     *
     * @param  array<string, mixed>  $raw
     * @return array{search: string, department: string, is_active: string}
     */
    protected function normalizeFilters(array $raw): array
    {
        $readValue = static fn (mixed $value): string => (is_string($value) || is_int($value) || is_float($value))
            ? trim((string) $value)
            : '';

        $isActive = $readValue($raw['is_active'] ?? '');
        if ($isActive === 'true') {
            $isActive = '1';
        } elseif ($isActive === 'false') {
            $isActive = '0';
        } elseif (! in_array($isActive, ['0', '1'], true)) {
            $isActive = '';
        }

        return [
            'search' => $readValue($raw['search'] ?? ''),
            'department' => $readValue($raw['department'] ?? ''),
            'is_active' => $isActive,
        ];
    }
}
