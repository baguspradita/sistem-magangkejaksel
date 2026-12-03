<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodQuotaRequest;
use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\Quota;
use App\Models\SubmissionCategory;
use App\Services\ApplicantQuotaService;
use App\Services\PeriodArchiveService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodQuotaController extends Controller
{
    /**
     * Display a listing of the periods and their category quotas.
     */
    public function index(PeriodArchiveService $archiveService, ApplicantQuotaService $quotaService): View
    {
        $archiveService->archiveExpiredCompletedPeriods();

        $periods = Period::with(['quotas.category', 'histories.resetBy'])
            ->withCount('registrations')
            ->orderByDesc('is_active')
            ->orderByDesc('registration_start_at')
            ->orderByDesc('id')
            ->get();

        $categories = SubmissionCategory::orderBy('sort_order')->orderBy('id')->get();
        $cycleCounts = $archiveService->summarizeActiveCycleCounts($periods);
        $quotaSnapshots = $quotaService->snapshotsForPeriods($periods);

        foreach ($periods as $period) {
            $period->active_registrations_count = $cycleCounts[$period->id]['active'] ?? 0;
            $period->unfinished_registrations_count = $cycleCounts[$period->id]['unfinished'] ?? 0;
            $categoryFilled = $quotaSnapshots[$period->id]['category_filled'] ?? [];

            foreach ($this->limitedQuotas($period) as $quota) {
                $quota->filled = (int) ($categoryFilled[$quota->category_id] ?? 0);
            }
        }

        $totalPeriods = $periods->count();
        $activePeriods = $periods->where('is_active', true)->count();
        $totalCapacity = $periods->sum(fn (Period $period) => $this->limitedQuotas($period)->sum('capacity'));
        $totalFilled = $periods->sum(fn (Period $period) => $this->limitedQuotas($period)->sum('filled'));

        return view('admin.periods.index', compact(
            'periods',
            'categories',
            'totalPeriods',
            'activePeriods',
            'totalCapacity',
            'totalFilled'
        ));
    }

    /**
     * Show the form for editing the specified period.
     */
    public function edit(Period $period, ApplicantQuotaService $quotaService): View
    {
        $period->load('quotas.category');
        $categories = SubmissionCategory::orderBy('sort_order')->orderBy('id')->get();
        $limitedQuotas = $this->limitedQuotas($period);
        $quotaMap = $limitedQuotas->pluck('capacity', 'category_id')->toArray();

        foreach ($categories as $category) {
            if (array_key_exists($category->id, $quotaMap)) {
                continue;
            }

            if ($category->isMagangHukum()) {
                $quotaMap[$category->id] = min(
                    SubmissionCategory::MAX_MAGANG_QUOTA,
                    max(0, (int) ($period->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA))
                );
            } elseif ($category->isMagangNonHukum()) {
                $quotaMap[$category->id] = min(
                    SubmissionCategory::MAX_MAGANG_QUOTA,
                    max(0, (int) ($period->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA))
                );
            }
        }

        $filledMap = $quotaService->snapshot($period)['category_filled'];

        return view('admin.periods.edit', compact('period', 'categories', 'quotaMap', 'filledMap'));
    }

    /**
     * Update the specified period in storage.
     */
    public function update(PeriodQuotaRequest $request, Period $period): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $period) {
            $quotas = is_array($validated['quotas'] ?? null) ? $validated['quotas'] : [];
            $categories = SubmissionCategory::all();

            $kuotaHukum = $this->resolvePoolQuotaOnUpdate($period, $categories, SubmissionCategory::SLUG_MAGANG_HUKUM, 'kuota_hukum', (int) $validated['kuota_hukum'], $quotas);
            $kuotaNonHukum = $this->resolvePoolQuotaOnUpdate($period, $categories, SubmissionCategory::SLUG_MAGANG_NON_HUKUM, 'kuota_non_hukum_sma', (int) $validated['kuota_non_hukum_sma'], $quotas);

            $period->update([
                'name' => $validated['name'],
                'registration_start_at' => $validated['registration_start_at'],
                'registration_end_at' => $validated['registration_end_at'],
                'internship_start_date' => $validated['internship_start_date'],
                'internship_end_date' => $validated['internship_end_date'],
                'is_active' => (bool) ($validated['is_active'] ?? false),
                'kuota_hukum' => $kuotaHukum,
                'kuota_non_hukum_sma' => $kuotaNonHukum,
            ]);

            foreach ($categories as $category) {
                if ($category->isUnlimitedQuota()) {
                    Quota::where('period_id', $period->id)
                        ->where('category_id', $category->id)
                        ->delete();

                    continue;
                }

                if ($category->isMagangHukum() || $category->isMagangNonHukum()) {
                    $capacity = $category->isMagangHukum() ? $kuotaHukum : $kuotaNonHukum;
                } elseif (array_key_exists($category->id, $quotas) && $quotas[$category->id] !== null && $quotas[$category->id] !== '') {
                    $capacity = max(0, (int) $quotas[$category->id]);
                } else {
                    continue;
                }

                $quota = Quota::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'category_id' => $category->id,
                    ],
                    [
                        'capacity' => $capacity,
                    ]
                );
                Quota::syncFilled($period->id, $category->id, $period->quota_reset_at, $category, $quota);
            }
        });

        return redirect()->route('admin.periods.index')
            ->with('success', "Periode '{$period->name}' dan alokasi kuota berhasil diperbarui.");
    }

    /**
     * Filter hanya baris kuota untuk kategori yang memiliki batas kuota gelombang.
     */
    private function limitedQuotas(Period $period): Collection
    {
        return $period->quotas->filter(
            fn (Quota $quota): bool => $quota->category?->hasQuotaLimit() ?? false
        );
    }

    /**
     * Selesaikan nilai kuota pool Magang secara sinkron antara input period dan input quotas[category_id].
     */
    private function resolvePoolQuotaOnUpdate(
        Period $period,
        Collection $categories,
        string $categorySlug,
        string $periodField,
        int $submittedPeriodQuota,
        array $quotas
    ): int {
        $category = $categories->firstWhere('slug', $categorySlug);
        $resolved = $submittedPeriodQuota;

        if ($category && array_key_exists($category->id, $quotas) && $quotas[$category->id] !== null && $quotas[$category->id] !== '') {
            $submittedCategoryQuota = (int) $quotas[$category->id];
            $originalPeriodQuota = (int) $period->getOriginal($periodField);

            if ($submittedPeriodQuota === $originalPeriodQuota && $submittedCategoryQuota !== $submittedPeriodQuota) {
                $resolved = $submittedCategoryQuota;
            }
        }

        return min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, $resolved));
    }

    /**
     * Toggle the active status of the specified period.
     */
    public function toggleStatus(Period $period): RedirectResponse
    {
        $period->is_active = ! $period->is_active;
        $period->save();

        $statusText = $period->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back(fallback: route('admin.periods.index'))
            ->with('success', "Status periode '{$period->name}' berhasil {$statusText}.");
    }

    /**
     * Reset kuota siklus aktif gelombang menjadi 0 dengan menyimpan snapshot arsip terlebih dahulu.
     */
    public function resetQuota(Request $request, Period $period, PeriodArchiveService $archiveService): RedirectResponse
    {
        $unfinishedCount = $period->activeUnfinishedRegistrationsCount();

        if ($unfinishedCount > 0) {
            return redirect()->route('admin.periods.index')
                ->with('error', "Reset kuota diblokir: masih terdapat {$unfinishedCount} berkas/peserta aktif yang belum selesai atau ditolak pada gelombang '{$period->name}'.");
        }

        $validated = $request->validate([
            'cycle_label' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $history = $archiveService->archiveCycle(
                $period,
                $validated['cycle_label'] ?? null,
                $request->user()?->id,
                requireNoUnfinished: true
            );
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? "Reset kuota diblokir untuk gelombang '{$period->name}'.";

            return redirect()->route('admin.periods.index')
                ->with('error', $message);
        }

        return redirect()->route('admin.periods.index')
            ->with('success', "Kuota gelombang '{$period->name}' berhasil di-reset ke 0 dan diarsipkan sebagai '{$history->label}'.");
    }

    /**
     * Ekspor data pendaftar dan ringkasan kuota untuk satu gelombang (Print/PDF View).
     */
    public function export(Request $request, Period $period): View
    {
        $validated = $request->validate([
            'format' => ['nullable', 'in:pdf'],
            'history_id' => ['nullable', 'integer'],
        ]);

        $history = filled($validated['history_id'] ?? null)
            ? $period->histories()->findOrFail((int) $validated['history_id'])
            : null;

        $quotaSummary = $history
            ? $this->buildHistoryQuotaSummary($history)
            : $this->buildQuotaSummary($period);
        $categoryStats = $this->buildCategoryStats($period, $history);

        $registrations = ($history ? $history->registrationsQuery() : $period->activeCycleRegistrations())
            ->with([
                'user',
                'applicantProfile',
                'category',
                'practiceDetail',
                'activeRotation.jaksa',
                'rotations' => fn ($query) => $query->orderByDesc('rotation_round')->orderByDesc('id')->with('jaksa'),
            ])
            ->latest('id')
            ->get();

        return view('admin.periods.print', compact(
            'period',
            'history',
            'registrations',
            'quotaSummary',
            'categoryStats'
        ));
    }

    /**
     * Hitung ringkasan kapasitas, keterisian, dan sisa kuota dual-pool untuk gelombang tertentu.
     *
     * @return array{
     *     hukum: array{label: string, capacity: int, filled: int, remaining: int},
     *     non_hukum: array{label: string, capacity: int, filled: int, remaining: int},
     *     total_capacity: int,
     *     total_filled: int,
     *     total_remaining: int
     * }
     */
    private function buildQuotaSummary(Period $period): array
    {
        return app(PeriodArchiveService::class)->calculatePoolSummary($period);
    }

    /**
     * Hitung ringkasan kuota dari snapshot arsip siklus gelombang.
     *
     * @return array{
     *     hukum: array{label: string, capacity: int, filled: int, remaining: int},
     *     non_hukum: array{label: string, capacity: int, filled: int, remaining: int},
     *     total_capacity: int,
     *     total_filled: int,
     *     total_remaining: int
     * }
     */
    private function buildHistoryQuotaSummary(PeriodHistory $history): array
    {
        $hukumCapacity = max(0, (int) $history->kuota_hukum);
        $nonHukumCapacity = max(0, (int) $history->kuota_non_hukum_sma);
        $hukumFilled = max(0, (int) $history->filled_hukum);
        $nonHukumFilled = max(0, (int) $history->filled_non_hukum_sma);
        $hukumRemaining = max(0, $hukumCapacity - $hukumFilled);
        $nonHukumRemaining = max(0, $nonHukumCapacity - $nonHukumFilled);

        return [
            'hukum' => [
                'label' => 'Kuota Magang Hukum',
                'capacity' => $hukumCapacity,
                'filled' => $hukumFilled,
                'remaining' => $hukumRemaining,
            ],
            'non_hukum' => [
                'label' => 'Kuota Non-Hukum & SMA/SMK',
                'capacity' => $nonHukumCapacity,
                'filled' => $nonHukumFilled,
                'remaining' => $nonHukumRemaining,
            ],
            'total_capacity' => $hukumCapacity + $nonHukumCapacity,
            'total_filled' => $hukumFilled + $nonHukumFilled,
            'total_remaining' => $hukumRemaining + $nonHukumRemaining,
        ];
    }

    /**
     * Hitung jumlah pendaftar masuk per kategori untuk gelombang atau arsip siklus tertentu.
     *
     * @return list<array{id: int, name: string, slug: string, count: int}>
     */
    private function buildCategoryStats(Period $period, ?PeriodHistory $history = null): array
    {
        $categories = SubmissionCategory::orderBy('sort_order')->orderBy('id')->get();
        $baseQuery = $history ? $history->registrationsQuery() : $period->activeCycleRegistrations();
        $countsByCategory = $baseQuery
            ->selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return $categories->map(fn (SubmissionCategory $category): array => [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'count' => (int) $countsByCategory->get($category->id, 0),
        ])->values()->all();
    }
}
