<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\JaksaMentor;
use App\Models\Period;
use App\Models\PlacementRotation;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.reports.filters';

    public const VALID_STATUSES = [
        'draft',
        'diajukan',
        'perlu_perbaikan',
        'terverifikasi',
        'disetujui',
        'penempatan',
        'berlangsung',
        'selesai',
        'ditolak',
    ];

    /**
     * Seksi/Bidang Kejaksaan Negeri Sleman.
     */
    public const DEPARTMENTS = [
        'pidum' => 'Pidana Umum (Pidum)',
        'pidsus' => 'Pidana Khusus (Pidsus)',
        'datun' => 'Perdata dan TUN (Datun)',
        'intel' => 'Intelijen',
        'barang_bukti' => 'Pengelolaan Barang Bukti & PB3R',
        'pembinaan' => 'Pembinaan (Kepegawaian & Tata Usaha)',
    ];

    /**
     * Tampilkan pratinjau rekapitulasi laporan pendaftar dengan filter multi-kriteria.
     */
    public function index(Request $request): View
    {
        if ($request->query('format') === 'pdf') {
            return $this->exportPdf($request);
        }

        $periods = Period::orderByDesc('is_active')->latest()->get();
        $categories = SubmissionCategory::orderBy('sort_order')->get();
        $departments = Department::activeOptionsWithFallback();

        $activeFilters = $this->resolveActiveFilters($request);
        $baseQuery = $this->buildBaseFilteredQuery($request, $activeFilters);

        $statusCounts = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN registrations.status = 'diajukan' THEN 1 ELSE 0 END), 0) AS diajukan,
                COALESCE(SUM(CASE WHEN registrations.status = 'perlu_perbaikan' THEN 1 ELSE 0 END), 0) AS perbaikan,
                COALESCE(SUM(CASE WHEN registrations.status IN ('terverifikasi', 'disetujui') THEN 1 ELSE 0 END), 0) AS terverifikasi,
                COALESCE(SUM(CASE WHEN registrations.status IN ('penempatan', 'berlangsung') THEN 1 ELSE 0 END), 0) AS berlangsung,
                COALESCE(SUM(CASE WHEN registrations.status = 'selesai' THEN 1 ELSE 0 END), 0) AS selesai
            ")
            ->toBase()
            ->first();

        $summaryStats = [
            'total' => (int) ($statusCounts->total ?? 0),
            'diajukan' => (int) ($statusCounts->diajukan ?? 0),
            'perbaikan' => (int) ($statusCounts->perbaikan ?? 0),
            'terverifikasi' => (int) ($statusCounts->terverifikasi ?? 0),
            'berlangsung' => (int) ($statusCounts->berlangsung ?? 0),
            'selesai' => (int) ($statusCounts->selesai ?? 0),
        ];

        $registrations = $this->applyReportEagerLoads($baseQuery)
            ->latest('id')
            ->paginate(15);

        return view('admin.reports.index', compact(
            'periods',
            'categories',
            'departments',
            'registrations',
            'summaryStats',
            'activeFilters'
        ));
    }

    /**
     * Simpan filter laporan ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $filters = $this->normalizeFilters($request->only([
            'period_id',
            'category_id',
            'bidang',
            'department',
            'status',
            'institution',
            'start_date',
            'end_date',
        ]));

        session()->put(self::FILTER_SESSION_KEY, $filters);

        return redirect()->route('admin.reports.index');
    }

    /**
     * Hapus seluruh filter aktif laporan dari session (PRG privacy-first).
     */
    public function resetFilter(Request $request): RedirectResponse
    {
        session()->forget(self::FILTER_SESSION_KEY);

        return redirect()->route('admin.reports.index');
    }

    /**
     * Tampilkan cetak laporan resmi berformat PDF/Print dengan kop surat Kejaksaan Negeri Sleman.
     */
    public function exportPdf(Request $request): View
    {
        $activeFilters = $this->resolveActiveFilters($request);
        $registrations = $this->buildFilteredQuery($request, $activeFilters)->get();

        $activePeriod = $activeFilters['period_id'] !== ''
            ? (Period::find((int) $activeFilters['period_id'])?->name ?? 'Semua Periode')
            : 'Semua Periode';

        $activeCategory = $activeFilters['category_id'] !== ''
            ? (SubmissionCategory::find((int) $activeFilters['category_id'])?->name ?? 'Semua Kategori')
            : 'Semua Kategori';

        $activeDepartment = $this->resolveDepartmentFilterLabel($activeFilters['bidang']);

        return view('admin.reports.print', compact(
            'registrations',
            'activePeriod',
            'activeCategory',
            'activeDepartment'
        ));
    }

    /**
     * Ambil rotasi aktif atau rotasi terbaru dari koleksi relasi yang sudah di-eager load.
     */
    public static function resolveDisplayRotation(Registration $registration): ?PlacementRotation
    {
        $activeRotation = $registration->relationLoaded('activeRotation')
            ? $registration->activeRotation
            : $registration->rotations
                ->where('status', 'active')
                ->sort(fn (PlacementRotation $a, PlacementRotation $b): int => [$b->rotation_round, $b->id] <=> [$a->rotation_round, $a->id])
                ->first();

        return $activeRotation ?? $registration->rotations
            ->sort(fn (PlacementRotation $a, PlacementRotation $b): int => [$b->rotation_round, $b->id] <=> [$a->rotation_round, $a->id])
            ->first();
    }

    /**
     * Selesaikan label tampilan bidang melalui helper terpusat dengan mempertahankan label cetak laporan.
     */
    private function resolveDepartmentFilterLabel(string $deptInput): string
    {
        if ($deptInput === '') {
            return 'Semua Bidang';
        }

        return Department::resolveLabel($deptInput, self::DEPARTMENTS)
            ?? Department::resolveLabel($deptInput, JaksaMentor::DEPARTMENTS)
            ?? 'Semua Bidang';
    }

    /**
     * Bangun kueri Eloquent terfilter lengkap dengan eager loading untuk daftar & ekspor laporan.
     *
     * @param  array{period_id: string, category_id: string, bidang: string, status: string, institution: string, start_date: string, end_date: string}|null  $activeFilters
     */
    protected function buildFilteredQuery(Request $request, ?array $activeFilters = null): Builder
    {
        return $this->applyReportEagerLoads($this->buildBaseFilteredQuery($request, $activeFilters))
            ->latest('id');
    }

    /**
     * Bangun kueri dasar terfilter tanpa eager loading maupun pengurutan.
     *
     * @param  array{period_id: string, category_id: string, bidang: string, status: string, institution: string, start_date: string, end_date: string}|null  $activeFilters
     */
    protected function buildBaseFilteredQuery(Request $request, ?array $activeFilters = null): Builder
    {
        $filters = $activeFilters ?? $this->resolveActiveFilters($request);

        $query = Registration::query();

        if ($filters['period_id'] !== '') {
            $query->where('period_id', $filters['period_id']);
        }

        if ($filters['category_id'] !== '') {
            $query->where('category_id', $filters['category_id']);
        }

        if ($filters['bidang'] !== '') {
            $matchCodes = Department::matchingSlugs($filters['bidang']);
            $matchesDepartment = function (Builder $rotQuery) use ($matchCodes): void {
                $rotQuery->where(function (Builder $deptQuery) use ($matchCodes): void {
                    $deptQuery->whereIn('department', $matchCodes)
                        ->orWhereHas('jaksa', function (Builder $jaksaQuery) use ($matchCodes): void {
                            $jaksaQuery->whereIn('department', $matchCodes);
                        });
                });
            };

            $query->where(function (Builder $bidangQuery) use ($matchesDepartment): void {
                $bidangQuery->whereHas('rotations', function (Builder $rotQuery) use ($matchesDepartment): void {
                    $rotQuery->where('status', 'active');
                    $matchesDepartment($rotQuery);
                })->orWhere(function (Builder $fallbackQuery) use ($matchesDepartment): void {
                    $fallbackQuery->whereDoesntHave('rotations', function (Builder $rotQuery): void {
                        $rotQuery->where('status', 'active');
                    })->whereHas('rotations', function (Builder $rotQuery) use ($matchesDepartment): void {
                        $rotQuery->whereRaw(
                            'NOT EXISTS (SELECT 1 FROM placement_rotations AS pr_newer '
                            .'WHERE pr_newer.registration_id = placement_rotations.registration_id '
                            .'AND (pr_newer.rotation_round > placement_rotations.rotation_round '
                            .'OR (pr_newer.rotation_round = placement_rotations.rotation_round AND pr_newer.id > placement_rotations.id)))'
                        );
                        $matchesDepartment($rotQuery);
                    });
                });
            });
        }

        if ($filters['institution'] !== '') {
            $keyword = $filters['institution'];
            $query->whereHas('applicantProfile', function ($q) use ($keyword) {
                $q->where('institution_name', 'like', "%{$keyword}%");
            });
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['start_date'] !== '') {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if ($filters['end_date'] !== '') {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        return $query;
    }

    /**
     * Terapkan eager loading relasi yang benar-benar dipakai pada pratinjau, cetak, dan ekspor laporan.
     */
    protected function applyReportEagerLoads(Builder $query): Builder
    {
        return $query->with([
            'user',
            'applicantProfile',
            'category',
            'rotations' => fn ($rotQuery) => $rotQuery->orderByDesc('rotation_round')->orderByDesc('id')->with('jaksa'),
        ]);
    }

    /**
     * Ambil filter aktif dari session dengan fallback query string jika session belum diset.
     *
     * @return array{period_id: string, category_id: string, bidang: string, status: string, institution: string, start_date: string, end_date: string}
     */
    protected function resolveActiveFilters(Request $request): array
    {
        $sessionFilters = session(self::FILTER_SESSION_KEY, []);
        $hasSessionFilters = is_array($sessionFilters) && $sessionFilters !== [];

        $rawFilters = $hasSessionFilters
            ? $sessionFilters
            : array_intersect_key(
                $request->query(),
                array_flip([
                    'period_id',
                    'category_id',
                    'bidang',
                    'department',
                    'status',
                    'institution',
                    'start_date',
                    'end_date',
                ])
            );

        return $this->normalizeFilters((array) $rawFilters);
    }

    /**
     * Normalisasikan struktur parameter filter laporan.
     *
     * @param  array<string, mixed>  $raw
     * @return array{period_id: string, category_id: string, bidang: string, status: string, institution: string, start_date: string, end_date: string}
     */
    protected function normalizeFilters(array $raw): array
    {
        $readValue = static fn (mixed $value): string => (is_string($value) || is_int($value) || is_float($value))
            ? trim((string) $value)
            : '';

        $periodId = $readValue($raw['period_id'] ?? '');
        if ($periodId === 'all') {
            $periodId = '';
        }

        $categoryId = $readValue($raw['category_id'] ?? '');
        if ($categoryId === 'all') {
            $categoryId = '';
        }

        $bidang = $readValue($raw['bidang'] ?? '');
        if ($bidang === '') {
            $bidang = $readValue($raw['department'] ?? '');
        }
        if ($bidang === 'all') {
            $bidang = '';
        }

        $status = $readValue($raw['status'] ?? '');
        if ($status === 'all' || ! in_array($status, self::VALID_STATUSES, true)) {
            $status = '';
        }

        return [
            'period_id' => $periodId,
            'category_id' => $categoryId,
            'bidang' => $bidang,
            'status' => $status,
            'institution' => $readValue($raw['institution'] ?? ''),
            'start_date' => $readValue($raw['start_date'] ?? ''),
            'end_date' => $readValue($raw['end_date'] ?? ''),
        ];
    }
}
