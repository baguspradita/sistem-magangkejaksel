<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'period_id',
    'label',
    'name',
    'slug',
    'registration_start_at',
    'registration_end_at',
    'internship_start_date',
    'internship_end_date',
    'kuota_hukum',
    'kuota_non_hukum_sma',
    'filled_hukum',
    'filled_non_hukum_sma',
    'total_registrations',
    'started_at',
    'reset_at',
    'reset_by',
])]
class PeriodHistory extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'registration_start_at' => 'datetime',
            'registration_end_at' => 'datetime',
            'internship_start_date' => 'date',
            'internship_end_date' => 'date',
            'kuota_hukum' => 'integer',
            'kuota_non_hukum_sma' => 'integer',
            'filled_hukum' => 'integer',
            'filled_non_hukum_sma' => 'integer',
            'total_registrations' => 'integer',
            'started_at' => 'datetime',
            'reset_at' => 'datetime',
            'reset_by' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function resetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reset_by')->withTrashed();
    }

    /**
     * Format tanggal pelaksanaan program magang dalam bahasa Indonesia secara aman terhadap nilai null.
     */
    public function formattedInternshipSchedule(string $format = 'd F Y'): ?string
    {
        return Period::formatInternshipSchedule(
            $this->internship_start_date,
            $this->internship_end_date,
            $format,
        );
    }

    /**
     * Kembalikan query pendaftaran periode pada rentang siklus arsip ini.
     */
    public function registrationsQuery(): HasMany
    {
        return $this->hasMany(Registration::class, 'period_id', 'period_id')
            ->when(
                $this->started_at,
                fn ($query, $startedAt) => $query->where('created_at', '>=', $startedAt),
            )
            ->when(
                $this->reset_at,
                fn ($query, $resetAt) => $query->where('created_at', '<', $resetAt),
            );
    }
}
