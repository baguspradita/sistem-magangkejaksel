<?php

namespace App\Services;

use App\Models\Period;
use App\Models\PeriodHistory;
use App\Models\Registration;
use App\Models\SubmissionCategory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodArchiveService
{
    public function __construct(
        private ?ApplicantQuotaService $quotaService = null,
    ) {
        $this->quotaService ??= app(ApplicantQuotaService::class);
    }

    /**
     * Arsipkan siklus aktif gelombang ke tabel period_histories lalu reset kuota terisi menjadi 0.
     */
    public function archiveCycle(
        Period $period,
        ?string $label = null,
        ?int $resetBy = null,
        bool $requireNoUnfinished = false,
        bool $skipIfCycleEmpty = false,
    ): ?PeriodHistory {
        return DB::transaction(function () use ($period, $label, $resetBy, $requireNoUnfinished, $skipIfCycleEmpty): ?PeriodHistory {
            $lockedPeriod = Period::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($requireNoUnfinished) {
                $unfinishedCount = $lockedPeriod->activeUnfinishedRegistrationsCount();
                if ($unfinishedCount > 0) {
                    throw ValidationException::withMessages([
                        'period' => "Reset kuota diblokir: masih terdapat {$unfinishedCount} berkas/peserta aktif yang belum selesai atau ditolak pada gelombang '{$lockedPeriod->name}'.",
                    ]);
                }
            }

            if ($skipIfCycleEmpty) {
                if (! $lockedPeriod->activeCycleRegistrations()->exists() || $lockedPeriod->activeUnfinishedRegistrationsCount() > 0) {
                    return null;
                }
            }

            $resetAt = now();
            $resolvedLabel = filled($label)
                ? trim((string) $label)
                : 'Tahun '.($lockedPeriod->internship_end_date?->format('Y') ?? $lockedPeriod->registration_start_at?->format('Y') ?? $resetAt->format('Y'));

            $quotaSummary = $this->calculatePoolSummary($lockedPeriod);
            $totalRegistrations = $lockedPeriod->activeCycleRegistrations()->count();

            $history = PeriodHistory::create([
                'period_id' => $lockedPeriod->id,
                'label' => $resolvedLabel,
                'name' => $lockedPeriod->name,
                'slug' => $lockedPeriod->slug,
                'registration_start_at' => $lockedPeriod->registration_start_at,
                'registration_end_at' => $lockedPeriod->registration_end_at,
                'internship_start_date' => $lockedPeriod->internship_start_date,
                'internship_end_date' => $lockedPeriod->internship_end_date,
                'kuota_hukum' => $quotaSummary['hukum']['capacity'],
                'kuota_non_hukum_sma' => $quotaSummary['non_hukum']['capacity'],
                'filled_hukum' => $quotaSummary['hukum']['filled'],
                'filled_non_hukum_sma' => $quotaSummary['non_hukum']['filled'],
                'total_registrations' => $totalRegistrations,
                'started_at' => $lockedPeriod->quota_reset_at,
                'reset_at' => $resetAt,
                'reset_by' => $resetBy,
            ]);

            $lockedPeriod->update([
                'quota_reset_at' => $resetAt,
            ]);

            $lockedPeriod->load('quotas.category');
            $snapshot = $this->quotaService->snapshot($lockedPeriod);
            $categoryFilled = $snapshot['category_filled'];

            foreach ($lockedPeriod->quotas as $quota) {
                if (! $quota->category?->hasQuotaLimit()) {
                    continue;
                }

                $quota->update([
                    'filled' => (int) ($categoryFilled[$quota->category_id] ?? 0),
                ]);
            }

            return $history;
        });
    }

    /**
     * Arsipkan otomatis gelombang yang jadwal magangnya telah berakhir dan seluruh pesertanya tuntas.
     */
    public function archiveExpiredCompletedPeriods(): int
    {
        $periods = Period::whereNotNull('internship_end_date')
            ->whereDate('internship_end_date', '<', today())
            ->get();

        if ($periods->isEmpty()) {
            return 0;
        }

        $cycleCounts = $this->summarizeActiveCycleCounts($periods);
        $archivedCount = 0;

        foreach ($periods as $period) {
            $counts = $cycleCounts[$period->id] ?? ['active' => 0, 'unfinished' => 0];
            if ($counts['active'] === 0 || $counts['unfinished'] > 0) {
                continue;
            }

            if ($this->archiveCycle($period, null, null, false, true) !== null) {
                $archivedCount++;
            }
        }

        return $archivedCount;
    }

    /**
     * Hitung total pendaftaran siklus aktif dan yang masih berjalan per periode dalam 1 query batch.
     *
     * @param  Collection<int, Period>  $periods
     * @return array<int, array{active: int, unfinished: int}>
     */
    public function summarizeActiveCycleCounts(Collection $periods): array
    {
        if ($periods->isEmpty()) {
            return [];
        }

        $uniquePeriods = EloquentCollection::make($periods->unique('id')->values()->all());
        $blockingStatuses = Period::RESET_BLOCKING_STATUSES;
        $placeholders = implode(', ', array_fill(0, count($blockingStatuses), '?'));

        $query = Registration::query()
            ->select('period_id')
            ->selectRaw('COUNT(*) AS active_count')
            ->selectRaw(
                "SUM(CASE WHEN status IN ({$placeholders}) THEN 1 ELSE 0 END) AS unfinished_count",
                $blockingStatuses
            );

        $this->quotaService->applyPeriodsCycleScope($query, $uniquePeriods);

        $rows = $query->groupBy('period_id')->toBase()->get();

        $summary = [];
        foreach ($uniquePeriods as $period) {
            $summary[$period->id] = [
                'active' => 0,
                'unfinished' => 0,
            ];
        }

        foreach ($rows as $row) {
            if ($row->period_id === null) {
                continue;
            }

            $summary[(int) $row->period_id] = [
                'active' => (int) $row->active_count,
                'unfinished' => (int) $row->unfinished_count,
            ];
        }

        return $summary;
    }

    /**
     * Hitung ringkasan kapasitas, keterisian, dan sisa kuota dual-pool siklus aktif gelombang.
     *
     * @return array{
     *     hukum: array{label: string, capacity: int, filled: int, remaining: int},
     *     non_hukum: array{label: string, capacity: int, filled: int, remaining: int},
     *     total_capacity: int,
     *     total_filled: int,
     *     total_remaining: int
     * }
     */
    public function calculatePoolSummary(Period $period): array
    {
        $hukumCapacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($period->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA)));
        $nonHukumCapacity = min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($period->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA)));

        $hukumFilled = $this->quotaService->countEligiblePoolParticipants($period, true);
        $nonHukumFilled = $this->quotaService->countEligiblePoolParticipants($period, false);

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
}
