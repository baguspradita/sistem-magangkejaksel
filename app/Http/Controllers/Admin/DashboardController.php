<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use App\Services\ApplicantQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public const FILTER_SESSION_KEY = 'admin.dashboard.filters';

    /**
     * Tampilkan executive dashboard analytics admin (Layar 10 Mockup).
     */
    public function index(Request $request, ApplicantQuotaService $quotaService): View
    {
        $periods = Period::orderByDesc('is_active')->latest()->get();
        $activePeriod = Period::where('is_active', true)->first();

        $sessionFilters = session(self::FILTER_SESSION_KEY, []);
        $hasSessionFilters = is_array($sessionFilters) && $sessionFilters !== [];

        $rawPeriodId = $hasSessionFilters
            ? ($sessionFilters['period_id'] ?? '')
            : $request->query('period_id', '');

        $periodId = $this->normalizePeriodId($rawPeriodId);

        $selectedPeriod = $periodId !== ''
            ? (Period::find((int) $periodId) ?? $activePeriod ?? $periods->first())
            : ($activePeriod ?? $periods->first());

        // 1. Agregasi metrik dinamis
        $statusCounts = Registration::query()
            ->when($selectedPeriod, fn ($q) => $q->where('period_id', $selectedPeriod->id))
            ->selectRaw("
                COUNT(*) AS total_applicants,
                COALESCE(SUM(CASE WHEN status = 'diajukan' THEN 1 ELSE 0 END), 0) AS diajukan_count,
                COALESCE(SUM(CASE WHEN status = 'perlu_perbaikan' THEN 1 ELSE 0 END), 0) AS perlu_perbaikan_count,
                COALESCE(SUM(CASE WHEN status IN ('terverifikasi', 'disetujui') THEN 1 ELSE 0 END), 0) AS terverifikasi_count,
                COALESCE(SUM(CASE WHEN status IN ('berlangsung', 'penempatan') THEN 1 ELSE 0 END), 0) AS berlangsung_count,
                COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS completed_count
            ")
            ->toBase()
            ->first();

        $totalApplicants = (int) ($statusCounts->total_applicants ?? 0);
        $diajukanCount = (int) ($statusCounts->diajukan_count ?? 0);
        $perluPerbaikanCount = (int) ($statusCounts->perlu_perbaikan_count ?? 0);
        $terverifikasiCount = (int) ($statusCounts->terverifikasi_count ?? 0);
        $berlangsungCount = (int) ($statusCounts->berlangsung_count ?? 0);
        $completedCount = (int) ($statusCounts->completed_count ?? 0);

        $stats = [
            'total_applicants' => $totalApplicants,
            'pending_verification' => $diajukanCount,
            'needs_revision' => $perluPerbaikanCount,
            'verified' => $terverifikasiCount,
            'active_ongoing' => $berlangsungCount,
            'completed' => $completedCount,
            'diajukan' => $diajukanCount,
            'perlu_perbaikan' => $perluPerbaikanCount,
            'terverifikasi' => $terverifikasiCount,
            'berlangsung' => $berlangsungCount,
        ];

        // 2. Agregasi sebaran pendaftar per 5 Seksi resmi Kejaksaan Negeri Sleman
        $departmentDefs = [
            'pidum' => 'PIDUM - Pidana Umum',
            'pidsus' => 'PIDSUS - Pidana Khusus',
            'datun' => 'DATUN - Perdata dan TUN',
            'intel' => 'INTEL - Intelijen',
            'barang_bukti' => 'BARANG BUKTI (PB3R) - Pengelolaan Barang Bukti & PB3R',
        ];
        $departmentMatchMap = [
            'pidum' => ['pidum'],
            'pidsus' => ['pidsus'],
            'datun' => ['datun'],
            'intel' => ['intel', 'intelijen'],
            'barang_bukti' => ['barang_bukti', 'barang-bukti', 'pembinaan'],
        ];

        $departmentSelectParts = [];
        $departmentBindings = [];
        foreach ($departmentMatchMap as $deptCode => $matchCodes) {
            $placeholders = implode(', ', array_fill(0, count($matchCodes), '?'));
            $departmentSelectParts[] = "COUNT(DISTINCT CASE WHEN placement_rotations.department IN ({$placeholders}) OR jaksa_mentors.department IN ({$placeholders}) THEN registrations.id END) AS {$deptCode}_count";
            array_push($departmentBindings, ...$matchCodes, ...$matchCodes);
        }

        $departmentRow = DB::table('registrations')
            ->join('placement_rotations', 'placement_rotations.registration_id', '=', 'registrations.id')
            ->leftJoin('jaksa_mentors', 'jaksa_mentors.id', '=', 'placement_rotations.jaksa_id')
            ->when($selectedPeriod, fn ($q) => $q->where('registrations.period_id', $selectedPeriod->id))
            ->selectRaw(implode(', ', $departmentSelectParts), $departmentBindings)
            ->first();

        $departmentStats = [];
        $maxDeptCount = 1;
        foreach ($departmentDefs as $deptCode => $deptLabel) {
            $column = "{$deptCode}_count";
            $count = (int) ($departmentRow?->{$column} ?? 0);
            if ($count > $maxDeptCount) {
                $maxDeptCount = $count;
            }

            $departmentStats[$deptCode] = [
                'code' => $deptCode,
                'name' => $deptLabel,
                'count' => $count,
            ];
        }

        // 3. Monitoring Kuota Dual-Pool resmi Kejaksaan (Aturan Bisnis No. 2 & 3)
        // Kuota selalu mengacu pada periode terpilih atau periode aktif (tidak diagregasi lintas gelombang).
        $targetQuotaPeriod = $selectedPeriod ?? $activePeriod;

        if ($targetQuotaPeriod) {
            $kuotaHukumCapacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($targetQuotaPeriod->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA)));
            $kuotaNonHukumCapacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($targetQuotaPeriod->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA)));

            $poolRegistrations = Registration::with(['practiceDetail.studyProgram', 'category', 'activityDetail', 'applicantProfile'])
                ->where('period_id', $targetQuotaPeriod->id)
                ->when($targetQuotaPeriod->quota_reset_at, fn ($q, $resetAt) => $q->where('created_at', '>=', $resetAt))
                ->magangPlacementEligible()
                ->whereNotIn('status', ['draft', 'ditolak'])
                ->get();
        } else {
            $kuotaHukumCapacity = 0;
            $kuotaNonHukumCapacity = 0;
            $poolRegistrations = collect();
        }

        $kuotaHukumFilled = 0;
        $kuotaNonHukumFilled = 0;

        foreach ($poolRegistrations as $reg) {
            $count = max(1, (int) ($reg->practiceDetail?->jumlah_peserta ?? 1));

            if ($reg->isHukumMagang()) {
                $kuotaHukumFilled += $count;
            } else {
                $kuotaNonHukumFilled += $count;
            }
        }

        $dualPool = [
            'hukum_capacity' => $kuotaHukumCapacity,
            'hukum_filled' => $kuotaHukumFilled,
            'hukum_remaining' => max(0, $kuotaHukumCapacity - $kuotaHukumFilled),
            'hukum_percentage' => $kuotaHukumCapacity > 0 ? min(100, (int) round(($kuotaHukumFilled / $kuotaHukumCapacity) * 100)) : 0,
            'non_hukum_capacity' => $kuotaNonHukumCapacity,
            'non_hukum_filled' => $kuotaNonHukumFilled,
            'non_hukum_remaining' => max(0, $kuotaNonHukumCapacity - $kuotaNonHukumFilled),
            'non_hukum_percentage' => $kuotaNonHukumCapacity > 0 ? min(100, (int) round(($kuotaNonHukumFilled / $kuotaNonHukumCapacity) * 100)) : 0,
        ];

        // 3b. Agregasi sebaran per Kategori Pengajuan
        $categories = SubmissionCategory::orderBy('sort_order')->orderBy('id')->get();
        $categoryCounts = Registration::query()
            ->when($selectedPeriod, fn ($q) => $q->where('period_id', $selectedPeriod->id))
            ->selectRaw('category_id, COUNT(*) AS aggregate')
            ->groupBy('category_id')
            ->toBase()
            ->pluck('aggregate', 'category_id');

        $categoryStats = [];
        foreach ($categories as $cat) {
            $categoryStats[] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'count' => (int) $categoryCounts->get($cat->id, 0),
            ];
        }

        // 4. Kapasitas kuota terisi vs sisa untuk gelombang terpilih / aktif
        $quotaCapacity = 0;
        $quotaFilled = 0;
        $quotaRemaining = 0;
        $quotaPercentage = 0;
        $categoryQuotas = collect();

        if ($targetQuotaPeriod) {
            $targetQuotaPeriod->loadMissing('quotas.category');
            $categoryFilledMap = $quotaService->snapshot($targetQuotaPeriod)['category_filled'];

            $categoryQuotas = $targetQuotaPeriod->quotas
                ->sortBy(fn ($q) => $q->category?->sort_order ?? 999)
                ->values();

            foreach ($categoryQuotas as $qItem) {
                if ($qItem->category && ($qItem->category->isMagangHukum() || $qItem->category->isMagangNonHukum())) {
                    $qItem->capacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) $qItem->capacity));
                }
                $qItem->filled = (int) ($categoryFilledMap[$qItem->category_id] ?? 0);
            }

            $quotaCapacity = (int) $categoryQuotas->sum('capacity');
            $quotaFilled = (int) $categoryQuotas->sum('filled');
            $quotaRemaining = max(0, $quotaCapacity - $quotaFilled);
            $quotaPercentage = $quotaCapacity > 0
                ? min(100, (int) round(($quotaFilled / $quotaCapacity) * 100))
                : 0;
        }

        // 5. Tabel daftar pendaftar terbaru yang dapat difilter berdasarkan periode gelombang
        $recentQuery = Registration::with(['user', 'applicantProfile', 'category', 'period', 'activeRotation.jaksa', 'documents', 'statusNotifications']);
        if ($selectedPeriod) {
            $recentQuery->where('period_id', $selectedPeriod->id);
        }
        $recentRegistrations = $recentQuery->latest('updated_at')->latest()->take(10)->get();

        // 6. Daftar pemohon yang baru mengunggah ulang berkas revisi & siap diperiksa ulang
        $reuploadRegistrations = Registration::with(['user', 'category', 'documents', 'statusNotifications'])
            ->needsAdminNotification()
            ->latest('updated_at')
            ->get()
            ->filter(fn (Registration $reg) => $reg->isReuploadSubmission())
            ->values();

        return view('admin.dashboard.index', compact(
            'periods',
            'activePeriod',
            'selectedPeriod',
            'stats',
            'departmentStats',
            'maxDeptCount',
            'categoryStats',
            'quotaCapacity',
            'quotaFilled',
            'quotaRemaining',
            'quotaPercentage',
            'categoryQuotas',
            'targetQuotaPeriod',
            'recentRegistrations',
            'reuploadRegistrations',
            'categories',
            'dualPool'
        ));
    }

    /**
     * Simpan pilihan periode dashboard ke session (PRG privacy-first).
     */
    public function applyFilter(Request $request): RedirectResponse
    {
        $periodId = $this->normalizePeriodId($request->input('period_id', ''));

        session()->put(self::FILTER_SESSION_KEY, [
            'period_id' => $periodId,
        ]);

        return redirect()->route('admin.dashboard');
    }

    /**
     * Normalisasikan nilai period_id menjadi string angka atau string kosong.
     */
    protected function normalizePeriodId(mixed $value): string
    {
        $trimmed = (is_string($value) || is_int($value) || is_float($value))
            ? trim((string) $value)
            : '';

        return ctype_digit($trimmed) ? $trimmed : '';
    }
}
