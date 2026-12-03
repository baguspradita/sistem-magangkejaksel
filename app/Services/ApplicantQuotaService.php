<?php

namespace App\Services;

use App\Models\Period;
use App\Models\Quota;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\SubmissionCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicantQuotaService
{
    /**
     * @return array{
     *     categories: array<int, array{category: SubmissionCategory, capacity: int, filled: int, remaining: int}>,
     *     category_filled: array<int, int>,
     *     law: array{capacity: int, filled: int, remaining: int},
     *     non_law: array{capacity: int, filled: int, remaining: int}
     * }
     */
    public function snapshot(Period $period, bool $approvedOnly = false): array
    {
        return $this->snapshotsForPeriods(EloquentCollection::make([$period]), $approvedOnly)[$period->id];
    }

    /**
     * Hitung snapshot kuota untuk sekumpulan periode sekaligus hanya dengan 2 query batch.
     *
     * @param  Collection<int, Period>  $periods
     * @return array<int, array{
     *     categories: array<int, array{category: SubmissionCategory, capacity: int, filled: int, remaining: int}>,
     *     category_filled: array<int, int>,
     *     law: array{capacity: int, filled: int, remaining: int},
     *     non_law: array{capacity: int, filled: int, remaining: int}
     * }>
     */
    public function snapshotsForPeriods(Collection $periods, bool $approvedOnly = false): array
    {
        if ($periods->isEmpty()) {
            return [];
        }

        $uniquePeriods = EloquentCollection::make($periods->unique('id')->values()->all());
        $uniquePeriods->loadMissing('quotas.category');

        $registrationCounts = $this->applyPeriodsCycleScope(
            $this->applyQuotaScope(Registration::query(), $approvedOnly),
            $uniquePeriods
        )
            ->selectRaw('period_id, category_id, COUNT(*) AS aggregate')
            ->groupBy('period_id', 'category_id')
            ->toBase()
            ->get();

        $countsByPeriodCategory = [];
        foreach ($registrationCounts as $row) {
            if ($row->period_id === null || $row->category_id === null) {
                continue;
            }

            $countsByPeriodCategory[(int) $row->period_id][(int) $row->category_id] = (int) $row->aggregate;
        }

        $practiceSummary = $this->summarizePracticePoolsForPeriods($uniquePeriods, $approvedOnly);
        $lawFilledByPeriod = $practiceSummary['law_by_period'];
        $nonLawFilledByPeriod = $practiceSummary['non_law_by_period'];
        $extraParticipantsByPeriodCategory = $practiceSummary['extra_by_period_category'];

        $snapshots = [];
        foreach ($uniquePeriods as $period) {
            $snapshots[$period->id] = $this->assembleSnapshotForPeriod(
                $period,
                $countsByPeriodCategory[$period->id] ?? [],
                $extraParticipantsByPeriodCategory[$period->id] ?? [],
                $lawFilledByPeriod[$period->id] ?? 0,
                $nonLawFilledByPeriod[$period->id] ?? 0,
            );
        }

        return $snapshots;
    }

    public function ensureAvailable(?Period $period, SubmissionCategory $category, ?string $programCategory): void
    {
        if ($category->isUnlimitedQuota()) {
            return;
        }

        if ($period === null) {
            throw ValidationException::withMessages([
                'period_id' => 'Periode pendaftaran wajib dipilih untuk kategori magang.',
            ]);
        }

        if ($category->isPractice()) {
            $isLaw = $this->resolveIsLawPool($category, $programCategory);
            $capacity = $isLaw
                ? min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($period->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA)))
                : min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) ($period->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA)));

            $practiceSummary = $this->summarizePracticePoolsForPeriods(EloquentCollection::make([$period]));
            $filled = $isLaw
                ? ($practiceSummary['law_by_period'][$period->id] ?? 0)
                : ($practiceSummary['non_law_by_period'][$period->id] ?? 0);

            if ($filled >= $capacity) {
                throw ValidationException::withMessages([
                    'category_id' => $isLaw
                        ? 'Kuota Magang Hukum pada periode ini sudah penuh.'
                        : 'Kuota Magang Non-Hukum dan SMA/SMK pada periode ini sudah penuh.',
                ]);
            }

            return;
        }

        $quota = Quota::query()
            ->where('period_id', $period->id)
            ->where('category_id', $category->id)
            ->lockForUpdate()
            ->first();

        if (! $quota) {
            return;
        }

        $filled = Quota::calculateFilled($period->id, $category->id, $category, false, $period->quota_reset_at);

        if ($filled >= $quota->capacity) {
            throw ValidationException::withMessages([
                'category_id' => "Kuota layanan {$category->name} pada periode ini sudah penuh.",
            ]);
        }
    }

    /**
     * Hitung kapasitas pool Magang Hukum atau Non-Hukum untuk validasi admin (maksimal 25 peserta).
     */
    public function resolveAdminPoolCapacity(Period $period, SubmissionCategory $category): int
    {
        $isHukumPool = $category->isMagangHukum();
        $periodPoolLimit = $isHukumPool
            ? ($period->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA)
            : ($period->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA);

        $quotaRow = Quota::query()
            ->where('period_id', $period->id)
            ->where('category_id', $category->id)
            ->first();

        $configuredCapacity = $quotaRow
            ? min((int) $periodPoolLimit, (int) $quotaRow->capacity)
            : (int) $periodPoolLimit;

        return min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, $configuredCapacity));
    }

    /**
     * Hitung total peserta aktif pada pool Magang Hukum atau Non-Hukum dalam 1 query agregasi SQL
     * yang ekuivalen dengan filter isHukumMagang() dan scope magangPlacementEligible().
     */
    public function countEligiblePoolParticipants(
        Period $period,
        bool $isHukumPool,
        ?int $excludeRegistrationId = null,
    ): int {
        $activitySlugs = SubmissionCategory::allActivitySlugs();
        $practiceSlugs = array_merge(SubmissionCategory::MAGANG_SLUGS, SubmissionCategory::LEGACY_MAGANG_SLUGS);
        $hukumSlug = SubmissionCategory::SLUG_MAGANG_HUKUM;
        $nonHukumSlug = SubmissionCategory::SLUG_MAGANG_NON_HUKUM;

        $baseQuery = DB::table('registrations AS r')
            ->leftJoin('registration_practice_details AS rpd', 'rpd.registration_id', '=', 'r.id')
            ->leftJoin('registration_activity_details AS rad', 'rad.registration_id', '=', 'r.id')
            ->leftJoin('submission_categories AS sc', 'sc.id', '=', 'r.category_id')
            ->leftJoin('study_programs AS sp', 'sp.id', '=', 'rpd.study_program_id')
            ->leftJoin('applicant_profiles AS ap', 'ap.user_id', '=', 'r.user_id')
            ->where('r.period_id', $period->id)
            ->when($period->quota_reset_at, fn (QueryBuilder $query, $resetAt) => $query->where('r.created_at', '>=', $resetAt))
            ->whereNotIn('r.status', ['draft', 'ditolak'])
            ->whereNull('rad.id')
            ->where(function (QueryBuilder $query) use ($activitySlugs): void {
                $query->whereNull('sc.slug')
                    ->orWhereNotIn('sc.slug', $activitySlugs);
            })
            ->where(function (QueryBuilder $query) use ($practiceSlugs): void {
                $query->whereNotNull('rpd.id')
                    ->orWhereIn('sc.slug', $practiceSlugs);
            })
            ->when($excludeRegistrationId !== null, fn (QueryBuilder $query) => $query->where('r.id', '!=', $excludeRegistrationId))
            ->select([
                'r.period_id',
                'r.category_id',
            ])
            ->selectRaw(
                'CASE '
                .'WHEN sc.slug = ? THEN ? '
                .'WHEN sc.slug = ? THEN ? '
                .'WHEN rpd.id IS NOT NULL AND rpd.study_program_category IS NOT NULL THEN '
                ."CASE WHEN UPPER(rpd.study_program_category) = 'HUKUM' THEN 'HUKUM' ELSE 'NON_HUKUM' END "
                ."WHEN sp.id IS NOT NULL AND sp.kategori IS NOT NULL AND sp.kategori <> '' THEN "
                ."CASE WHEN UPPER(sp.kategori) = 'HUKUM' THEN 'HUKUM' ELSE 'NON_HUKUM' END "
                .'ELSE NULL END AS resolved_pool',
                [$hukumSlug, StudyProgram::KATEGORI_HUKUM, $nonHukumSlug, StudyProgram::KATEGORI_NON_HUKUM]
            );

        $needsFallbackSql = '(sc.slug IS NULL OR (sc.slug <> ? AND sc.slug <> ?)) '
            .'AND rpd.study_program_category IS NULL '
            ."AND (sp.id IS NULL OR sp.kategori IS NULL OR sp.kategori = '')";
        $rows = $this->aggregatePracticePoolRows($baseQuery, $needsFallbackSql, [$hukumSlug, $nonHukumSlug]);

        $targetPool = $isHukumPool ? StudyProgram::KATEGORI_HUKUM : StudyProgram::KATEGORI_NON_HUKUM;
        $total = 0;

        foreach ($rows as $row) {
            $pool = $row->resolved_pool ?? $this->resolveFallbackPracticePool($row, useBlankCheck: false);
            if ($pool === $targetPool) {
                $total += (int) $row->total_participants;
            }
        }

        return $total;
    }

    private function resolveIsLawPool(SubmissionCategory $category, ?string $programCategory): bool
    {
        if ($category->slug === SubmissionCategory::SLUG_MAGANG_HUKUM) {
            return true;
        }

        if ($category->slug === SubmissionCategory::SLUG_MAGANG_NON_HUKUM) {
            return false;
        }

        if (! in_array($programCategory, ['HUKUM', 'NON_HUKUM'], true)) {
            throw ValidationException::withMessages([
                'category_id' => 'Data program studi pada profil belum dapat digunakan untuk menghitung kuota magang.',
            ]);
        }

        return $programCategory === 'HUKUM';
    }

    /**
     * @param  array<int, int>  $countsByCategory
     * @param  array<int, int>  $extraParticipantsByCategory
     * @return array{
     *     categories: array<int, array{category: SubmissionCategory, capacity: int, filled: int, remaining: int}>,
     *     category_filled: array<int, int>,
     *     law: array{capacity: int, filled: int, remaining: int},
     *     non_law: array{capacity: int, filled: int, remaining: int}
     * }
     */
    private function assembleSnapshotForPeriod(
        Period $period,
        array $countsByCategory,
        array $extraParticipantsByCategory,
        int $lawFilled,
        int $nonLawFilled,
    ): array {
        $quotaCategoriesById = $period->quotas
            ->filter(fn (Quota $quota): bool => $quota->category !== null)
            ->mapWithKeys(fn (Quota $quota): array => [$quota->category_id => $quota->category]);

        $categoryFilled = [];
        foreach ($countsByCategory as $categoryId => $count) {
            $category = $quotaCategoriesById->get($categoryId);
            $extra = ($category === null || $category->isPracticeCategory())
                ? ($extraParticipantsByCategory[$categoryId] ?? 0)
                : 0;
            $categoryFilled[$categoryId] = $count + $extra;
        }

        foreach ($quotaCategoriesById as $categoryId => $category) {
            if (! array_key_exists($categoryId, $categoryFilled)) {
                $categoryFilled[$categoryId] = 0;
            }
        }

        $lawCapacity = min(
            SubmissionCategory::MAX_MAGANG_QUOTA,
            max(0, (int) ($period->kuota_hukum ?? SubmissionCategory::MAX_MAGANG_QUOTA))
        );
        $nonLawCapacity = min(
            SubmissionCategory::MAX_MAGANG_QUOTA,
            max(0, (int) ($period->kuota_non_hukum_sma ?? SubmissionCategory::MAX_MAGANG_QUOTA))
        );

        return [
            'categories' => $period->quotas
                ->filter(fn (Quota $quota): bool => $quota->category !== null)
                ->map(function (Quota $quota) use ($categoryFilled): array {
                    $capacity = ($quota->category->isMagangHukum() || $quota->category->isMagangNonHukum())
                        ? min(SubmissionCategory::MAX_MAGANG_QUOTA, max(0, (int) $quota->capacity))
                        : max(0, (int) $quota->capacity);
                    $filled = (int) ($categoryFilled[$quota->category_id] ?? 0);

                    return [
                        'category' => $quota->category,
                        'capacity' => $capacity,
                        'filled' => $filled,
                        'remaining' => max(0, $capacity - $filled),
                    ];
                })
                ->values()
                ->all(),
            'category_filled' => $categoryFilled,
            'law' => [
                'capacity' => $lawCapacity,
                'filled' => $lawFilled,
                'remaining' => max(0, $lawCapacity - $lawFilled),
            ],
            'non_law' => [
                'capacity' => $nonLawCapacity,
                'filled' => $nonLawFilled,
                'remaining' => max(0, $nonLawCapacity - $nonLawFilled),
            ],
        ];
    }

    private function applyQuotaScope(Builder $query, bool $approvedOnly): Builder
    {
        return $approvedOnly ? $query->approvedForQuota() : $query->occupyingQuota();
    }

    private function applyActiveCycleScope(Builder $query, Period $period): Builder
    {
        return $query->when(
            $period->quota_reset_at,
            fn (Builder $q, $resetAt) => $q->where('created_at', '>=', $resetAt)
        );
    }

    /**
     * Terapkan filter siklus aktif (quota_reset_at) untuk sekumpulan periode sekaligus.
     *
     * @param  Collection<int, Period>  $periods
     */
    public function applyPeriodsCycleScope(
        Builder|QueryBuilder $query,
        Collection $periods,
        string $columnPrefix = '',
    ): Builder|QueryBuilder {
        $periodColumn = "{$columnPrefix}period_id";
        $createdAtColumn = "{$columnPrefix}created_at";
        $periodIds = $periods->pluck('id')->all();
        $query->whereIn($periodColumn, $periodIds);

        $hasResetAt = $periods->contains(fn (Period $period): bool => $period->quota_reset_at !== null);
        if (! $hasResetAt) {
            return $query;
        }

        return $query->where(function (Builder|QueryBuilder $outer) use ($periods, $periodColumn, $createdAtColumn): void {
            foreach ($periods as $period) {
                $outer->orWhere(function (Builder|QueryBuilder $inner) use ($period, $periodColumn, $createdAtColumn): void {
                    $inner->where($periodColumn, $period->id);
                    if ($period->quota_reset_at !== null) {
                        $inner->where($createdAtColumn, '>=', $period->quota_reset_at);
                    }
                });
            }
        });
    }

    /**
     * Ringkas keterisian pool Hukum, Non-Hukum, dan ekstra peserta kelompok untuk sekumpulan periode dalam 1 query.
     *
     * @param  Collection<int, Period>  $periods
     * @return array{
     *     law_by_period: array<int, int>,
     *     non_law_by_period: array<int, int>,
     *     extra_by_period_category: array<int, array<int, int>>
     * }
     */
    private function summarizePracticePoolsForPeriods(Collection $periods, bool $approvedOnly = false): array
    {
        $baseQuery = DB::table('registration_practice_details AS rpd')
            ->join('registrations AS r', 'r.id', '=', 'rpd.registration_id')
            ->leftJoin('study_programs AS sp', 'sp.id', '=', 'rpd.study_program_id')
            ->leftJoin('applicant_profiles AS ap', 'ap.user_id', '=', 'r.user_id')
            ->select([
                'r.period_id',
                'r.category_id',
            ])
            ->selectRaw(
                'CASE '
                .'WHEN rpd.study_program_category IS NOT NULL THEN '
                ."CASE WHEN UPPER(rpd.study_program_category) = 'HUKUM' THEN 'HUKUM' ELSE 'NON_HUKUM' END "
                ."WHEN sp.id IS NOT NULL AND sp.kategori IS NOT NULL AND sp.kategori <> '' THEN "
                ."CASE WHEN UPPER(sp.kategori) = 'HUKUM' THEN 'HUKUM' ELSE 'NON_HUKUM' END "
                .'ELSE NULL END AS resolved_pool'
            );

        if ($approvedOnly) {
            $baseQuery->whereIn('r.status', Registration::APPROVED_STATUSES);
        } else {
            $baseQuery->whereNotIn('r.status', ['draft', 'ditolak']);
        }

        $this->applyPeriodsCycleScope($baseQuery, $periods, 'r.');

        $needsFallbackSql = 'rpd.study_program_category IS NULL '
            ."AND (sp.id IS NULL OR sp.kategori IS NULL OR sp.kategori = '')";
        $rows = $this->aggregatePracticePoolRows($baseQuery, $needsFallbackSql, [], includeExtraParticipants: true);

        $lawFilledByPeriod = [];
        $nonLawFilledByPeriod = [];
        $extraParticipantsByPeriodCategory = [];

        foreach ($rows as $row) {
            if ($row->period_id === null) {
                continue;
            }

            $periodId = (int) $row->period_id;
            $participants = (int) $row->total_participants;
            $extra = (int) $row->total_extra_participants;

            $pool = $row->resolved_pool ?? $this->resolveFallbackPracticePool($row, useBlankCheck: true);
            if ($pool === StudyProgram::KATEGORI_HUKUM) {
                $lawFilledByPeriod[$periodId] = ($lawFilledByPeriod[$periodId] ?? 0) + $participants;
            } else {
                $nonLawFilledByPeriod[$periodId] = ($nonLawFilledByPeriod[$periodId] ?? 0) + $participants;
            }

            if ($row->category_id !== null && $extra > 0) {
                $categoryId = (int) $row->category_id;
                $extraParticipantsByPeriodCategory[$periodId][$categoryId] =
                    ($extraParticipantsByPeriodCategory[$periodId][$categoryId] ?? 0) + $extra;
            }
        }

        return [
            'law_by_period' => $lawFilledByPeriod,
            'non_law_by_period' => $nonLawFilledByPeriod,
            'extra_by_period_category' => $extraParticipantsByPeriodCategory,
        ];
    }

    /**
     * Eksekusi subquery agregasi pool Hukum vs Non-Hukum dengan kolom fallback hanya untuk baris ambigu.
     *
     * @param  array<int, mixed>  $needsFallbackBindings
     * @return Collection<int, object>
     */
    private function aggregatePracticePoolRows(
        QueryBuilder $baseQuery,
        string $needsFallbackSql,
        array $needsFallbackBindings,
        bool $includeExtraParticipants = false,
    ): Collection {
        $baseQuery
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN sp.id ELSE NULL END AS fallback_sp_id", $needsFallbackBindings)
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN sp.name ELSE NULL END AS fallback_sp_name", $needsFallbackBindings)
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN sp.faculty ELSE NULL END AS fallback_sp_faculty", $needsFallbackBindings)
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN rpd.study_program ELSE NULL END AS fallback_rpd_program", $needsFallbackBindings)
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN rpd.faculty ELSE NULL END AS fallback_rpd_faculty", $needsFallbackBindings)
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN ap.study_program ELSE NULL END AS fallback_ap_program", $needsFallbackBindings)
            ->selectRaw("CASE WHEN {$needsFallbackSql} THEN ap.faculty ELSE NULL END AS fallback_ap_faculty", $needsFallbackBindings)
            ->selectRaw('CASE WHEN rpd.jumlah_peserta > 1 THEN rpd.jumlah_peserta ELSE 1 END AS participants');

        if ($includeExtraParticipants) {
            $baseQuery->selectRaw('CASE WHEN rpd.jumlah_peserta > 1 THEN rpd.jumlah_peserta - 1 ELSE 0 END AS extra_participants');
        }

        $groupColumns = [
            'period_id',
            'category_id',
            'resolved_pool',
            'fallback_sp_id',
            'fallback_sp_name',
            'fallback_sp_faculty',
            'fallback_rpd_program',
            'fallback_rpd_faculty',
            'fallback_ap_program',
            'fallback_ap_faculty',
        ];

        $outerQuery = DB::query()
            ->fromSub($baseQuery, 'practice_rows')
            ->select($groupColumns)
            ->selectRaw('SUM(participants) AS total_participants');

        if ($includeExtraParticipants) {
            $outerQuery->selectRaw('SUM(extra_participants) AS total_extra_participants');
        }

        return $outerQuery->groupBy($groupColumns)->get();
    }

    /**
     * Evaluasi pool Hukum vs Non-Hukum untuk baris legacy yang tidak memiliki kategori prodi eksplisit di DB.
     */
    private function resolveFallbackPracticePool(object $row, bool $useBlankCheck): string
    {
        if ($row->fallback_sp_id !== null) {
            $haystack = strtolower(($row->fallback_sp_name ?? '').' '.($row->fallback_sp_faculty ?? ''));
            if (str_contains($haystack, 'smk') || str_contains($haystack, 'kejuruan')) {
                return StudyProgram::KATEGORI_NON_HUKUM;
            }

            return StudyProgram::categoryFromName($row->fallback_sp_name, $row->fallback_sp_faculty) === StudyProgram::KATEGORI_HUKUM
                ? StudyProgram::KATEGORI_HUKUM
                : StudyProgram::KATEGORI_NON_HUKUM;
        }

        if ($useBlankCheck) {
            $programName = $row->fallback_rpd_program;
            $faculty = $row->fallback_rpd_faculty;
            if (blank($programName)) {
                $programName = $row->fallback_ap_program;
                $faculty = $faculty ?? $row->fallback_ap_faculty;
            }
        } else {
            $programName = $row->fallback_rpd_program ?? $row->fallback_ap_program;
            $faculty = $row->fallback_rpd_faculty ?? $row->fallback_ap_faculty;
        }

        return StudyProgram::categoryFromName($programName, $faculty) === StudyProgram::KATEGORI_HUKUM
            ? StudyProgram::KATEGORI_HUKUM
            : StudyProgram::KATEGORI_NON_HUKUM;
    }
}
