<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'period_id',
    'category_id',
    'capacity',
    'filled',
])]
class Quota extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'category_id' => 'integer',
            'capacity' => 'integer',
            'filled' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SubmissionCategory::class, 'category_id');
    }

    public function remainingQuota(): int
    {
        return max(0, $this->capacity - $this->filled);
    }

    public function isFull(): bool
    {
        return $this->filled >= $this->capacity;
    }

    /**
     * Hitung jumlah pengisi aktual untuk periode dan kategori tertentu.
     * Untuk kategori Magang/PKL dihitung berdasarkan total jumlah_peserta aktif;
     * gunakan $approvedOnly = true untuk hanya menghitung status yang sudah disetujui.
     */
    public static function calculateFilled(
        int $periodId,
        int $categoryId,
        ?SubmissionCategory $category = null,
        bool $approvedOnly = false,
        CarbonInterface|false|null $quotaResetAt = false,
    ): int {
        $category = $category ?? SubmissionCategory::find($categoryId);
        // Gunakan false sebagai sentinel agar nilai null eksplisit tidak memicu query Period ulang.
        $resolvedResetAt = $quotaResetAt === false
            ? Period::whereKey($periodId)->value('quota_reset_at')
            : $quotaResetAt;

        $query = Registration::query()
            ->where('registrations.period_id', $periodId)
            ->where('registrations.category_id', $categoryId)
            ->when($resolvedResetAt, fn ($q, $resetAt) => $q->where('registrations.created_at', '>=', $resetAt));

        if ($approvedOnly) {
            $query->approvedForQuota();
        } else {
            $query->occupyingQuota();
        }

        if ($category && $category->isPracticeCategory()) {
            return (int) ($query
                ->leftJoin(
                    'registration_practice_details',
                    'registration_practice_details.registration_id',
                    '=',
                    'registrations.id'
                )
                ->selectRaw(
                    'COALESCE(SUM(COALESCE(CASE WHEN registration_practice_details.jumlah_peserta > 1 '
                    .'THEN registration_practice_details.jumlah_peserta ELSE 1 END, 1)), 0) AS total_filled'
                )
                ->value('total_filled') ?? 0);
        }

        return $query->count();
    }

    /**
     * Sinkronkan kolom filled pada baris Quota sesuai data pendaftaran aktual.
     */
    public static function syncFilled(
        ?int $periodId,
        ?int $categoryId,
        CarbonInterface|false|null $quotaResetAt = false,
        ?SubmissionCategory $category = null,
        ?self $quota = null,
    ): void {
        if (! $periodId || ! $categoryId) {
            return;
        }

        if ($quota === null) {
            $quotaQuery = self::query()
                ->where('period_id', $periodId)
                ->where('category_id', $categoryId);

            $relations = array_values(array_filter([
                $quotaResetAt === false ? 'period' : null,
                $category === null ? 'category' : null,
            ]));

            if ($relations !== []) {
                $quotaQuery->with($relations);
            }

            $quota = $quotaQuery->first();
        }

        if (! $quota) {
            return;
        }

        $resolvedResetAt = $quotaResetAt === false
            ? ($quota->relationLoaded('period') ? $quota->period?->quota_reset_at : false)
            : $quotaResetAt;
        $resolvedCategory = $category ?? ($quota->relationLoaded('category') ? $quota->category : null);

        $quota->update([
            'filled' => self::calculateFilled($periodId, $categoryId, $resolvedCategory, false, $resolvedResetAt),
        ]);
    }
}
