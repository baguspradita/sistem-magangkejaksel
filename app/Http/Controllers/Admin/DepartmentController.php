<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\PlacementRotation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.departments.filters';

    /**
     * Tampilkan daftar master bidang, statistik bento, serta filter pencarian dan status.
     */
    public function index(Request $request): View
    {
        $rawFilters = $request->session()->has(self::FILTER_SESSION_KEY)
            ? (array) $request->session()->get(self::FILTER_SESSION_KEY, [])
            : [
                'q' => $request->query('q', ''),
                'is_active' => $request->query('is_active', 'all'),
            ];

        $activeFilters = $this->normalizeFilters($rawFilters);
        $search = $activeFilters['q'];
        $statusFilter = $activeFilters['is_active'];

        $query = Department::withCount(['activePlacementRotations']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('abbreviation', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $departments = $query->latest('id')->paginate(10);

        $departmentStats = Department::query()
            ->selectRaw('
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS inactive
            ')
            ->toBase()
            ->first();

        $stats = [
            'total' => (int) ($departmentStats->total ?? 0),
            'active' => (int) ($departmentStats->active ?? 0),
            'inactive' => (int) ($departmentStats->inactive ?? 0),
            'active_interns' => PlacementRotation::where('status', 'active')->count(),
        ];

        return view('admin.departments.index', compact(
            'departments',
            'stats',
            'search',
            'statusFilter',
            'activeFilters'
        ));
    }

    /**
     * Simpan filter pencarian & status ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $request->session()->put(self::FILTER_SESSION_KEY, $this->normalizeFilters([
            'q' => $request->input('q', ''),
            'is_active' => $request->input('is_active', 'all'),
        ]));

        return redirect()->route('admin.departments.index');
    }

    /**
     * Reset filter session bidang.
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        $request->session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.departments.index');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{q: string, is_active: string}
     */
    private function normalizeFilters(array $input): array
    {
        $search = is_scalar($input['q'] ?? null) ? trim((string) $input['q']) : '';
        $rawStatus = is_scalar($input['is_active'] ?? null) ? strtolower(trim((string) $input['is_active'])) : 'all';

        if ($rawStatus === 'active' || $rawStatus === '1') {
            $statusFilter = 'active';
        } elseif ($rawStatus === 'inactive' || $rawStatus === '0') {
            $statusFilter = 'inactive';
        } else {
            $statusFilter = 'all';
        }

        return [
            'q' => $search,
            'is_active' => $statusFilter,
        ];
    }

    /**
     * Simpan data bidang baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDepartment($request);

        $department = Department::create($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', "Bidang {$department->name} berhasil ditambahkan.");
    }

    /**
     * Perbarui data bidang yang sudah ada.
     */
    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $this->validateDepartment($request, $department);

        $oldSlug = $department->slug;

        DB::transaction(function () use ($department, $validated, $oldSlug) {
            $department->update($validated);

            if ($oldSlug !== $validated['slug']) {
                PlacementRotation::where('department', $oldSlug)->update(['department' => $validated['slug']]);
                JaksaMentor::where('department', $oldSlug)->update(['department' => $validated['slug']]);
            }
        });

        return redirect()->route('admin.departments.index')
            ->with('success', "Data bidang {$department->name} berhasil diperbarui.");
    }

    /**
     * Validasi dan normalisasi input formulir master bidang.
     *
     * @return array<string, mixed>
     */
    protected function validateDepartment(Request $request, ?Department $department = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        $abbreviation = trim((string) $request->input('abbreviation', ''));
        $invalidAbbreviationSlug = false;

        if ($rawSlug === '') {
            if ($department !== null && filled($department->abbreviation) && trim((string) $department->abbreviation) === $abbreviation) {
                // Jika saat update singkatan tidak berubah, pertahankan slug yang sudah ada
                $request->merge(['slug' => $department->slug]);
            } elseif (filled($abbreviation)) {
                $generatedSlug = Str::slug($abbreviation, '-');
                if ($generatedSlug === '') {
                    $invalidAbbreviationSlug = true;
                } else {
                    $request->merge(['slug' => $generatedSlug]);
                }
            } else {
                $source = trim((string) $request->input('name', ''));
                if (filled($source)) {
                    $request->merge(['slug' => Str::slug($source, '-')]);
                } elseif ($department !== null) {
                    $request->merge(['slug' => $department->slug]);
                }
            }
        }

        $uniqueSlugRule = Rule::unique('departments', 'slug');
        if ($department !== null) {
            $uniqueSlugRule->ignore($department->id);
        }

        $validated = $request->validate([
            'slug' => [Rule::requiredIf(! $invalidAbbreviationSlug), 'nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/', $uniqueSlugRule],
            'name' => ['required', 'string', 'max:150'],
            'abbreviation' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($invalidAbbreviationSlug): void {
                    if ($invalidAbbreviationSlug) {
                        $fail('Singkatan bidang harus mengandung huruf atau angka yang valid.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'target_quota' => ['nullable', 'integer', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'slug.required' => 'Slug bidang wajib diisi.',
            'slug.max' => 'Slug bidang maksimal 50 karakter.',
            'slug.regex' => 'Slug bidang hanya boleh berisi huruf kecil, angka, atau tanda hubung (-).',
            'slug.unique' => 'Singkatan atau slug bidang ini sudah digunakan oleh bidang lain.',
            'name.required' => 'Nama lengkap bidang wajib diisi.',
            'name.max' => 'Nama lengkap bidang maksimal 150 karakter.',
            'abbreviation.required' => 'Singkatan bidang wajib diisi.',
            'abbreviation.max' => 'Singkatan bidang maksimal 50 karakter.',
            'description.max' => 'Deskripsi bidang maksimal 2000 karakter.',
            'target_quota.integer' => 'Kebutuhan peserta harus berupa angka.',
            'target_quota.min' => 'Kebutuhan peserta minimal 0.',
            'target_quota.max' => 'Kebutuhan peserta maksimal 100.',
            'sort_order.integer' => 'Urutan tampilan harus berupa angka.',
            'sort_order.min' => 'Urutan tampilan minimal 0.',
        ]);

        $validated['abbreviation'] = trim((string) $validated['abbreviation']);
        $validated['description'] = filled($validated['description'] ?? null)
            ? trim((string) $validated['description'])
            : null;
        $validated['target_quota'] = (int) ($validated['target_quota'] ?? 0);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active', $department?->is_active ?? true);

        return $validated;
    }

    /**
     * Toggle status aktif/nonaktif bidang.
     */
    public function toggleStatus(Department $department): RedirectResponse
    {
        $department->update([
            'is_active' => ! $department->is_active,
        ]);

        $statusText = $department->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back(fallback: route('admin.departments.index'))
            ->with('success', "Status bidang {$department->name} berhasil {$statusText}.");
    }

    /**
     * Hapus bidang jika tidak memiliki riwayat penempatan peserta.
     */
    public function destroy(Department $department): RedirectResponse
    {
        if ($department->placementRotations()->exists()) {
            return redirect()->route('admin.departments.index')
                ->with('error', 'Bidang tidak dapat dihapus karena masih memiliki riwayat penempatan peserta terkait. Silakan nonaktifkan bidang jika tidak ingin digunakan lagi.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')
            ->with('success', 'Bidang berhasil dihapus.');
    }
}
