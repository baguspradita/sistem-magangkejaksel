<?php

namespace App\Models;

use App\Models\Concerns\GeneratesUniqueSlug;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'registration_start_at',
    'registration_end_at',
    'internship_start_date',
    'internship_end_date',
    'is_active',
    'kuota_hukum',
    'kuota_non_hukum_sma',
    'quota_reset_at',
])]
class Period extends Model
{
    use GeneratesUniqueSlug;
    use HasFactory;

    /**
     * Status pendaftaran aktif yang memblokir reset kuota siklus hingga berkas dituntaskan.
     *
     * @var list<string>
     */
    public const RESET_BLOCKING_STATUSES = [
        'diajukan',
        'perlu_perbaikan',
        'terverifikasi',
        'disetujui',
        'penempatan',
        'berlangsung',
    ];

    protected function casts(): array
    {
        return [
            'registration_start_at' => 'datetime',
            'registration_end_at' => 'datetime',
            'internship_start_date' => 'date',
            'internship_end_date' => 'date',
            'is_active' => 'boolean',
            'kuota_hukum' => 'integer',
            'kuota_non_hukum_sma' => 'integer',
            'quota_reset_at' => 'datetime',
        ];
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(Quota::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PeriodHistory::class)->latest('reset_at')->latest('id');
    }

    /**
     * Kembalikan query pendaftaran periode ini yang berada pada siklus kuota aktif saat ini.
     */
    public function activeCycleRegistrations(): HasMany
    {
        return $this->registrations()->when(
            $this->quota_reset_at,
            fn ($query, $resetAt) => $query->where('created_at', '>=', $resetAt),
        );
    }

    /**
     * Hitung jumlah pendaftaran siklus aktif yang masih dalam proses atau sedang magang.
     */
    public function activeUnfinishedRegistrationsCount(): int
    {
        return $this->activeCycleRegistrations()
            ->whereIn('status', self::RESET_BLOCKING_STATUSES)
            ->count();
    }

    /**
     * Format tanggal pelaksanaan program magang dalam bahasa Indonesia secara aman terhadap nilai null.
     */
    public function formattedInternshipSchedule(string $format = 'd F Y'): ?string
    {
        return self::formatInternshipSchedule($this->internship_start_date, $this->internship_end_date, $format);
    }

    /**
     * Format rentang tanggal pelaksanaan program magang dalam bahasa Indonesia secara aman terhadap nilai null.
     */
    public static function formatInternshipSchedule(
        ?CarbonInterface $startDate,
        ?CarbonInterface $endDate,
        string $format = 'd F Y',
    ): ?string {
        if (! $startDate && ! $endDate) {
            return null;
        }

        $start = $startDate?->copy()->locale('id')->translatedFormat($format);
        $end = $endDate?->copy()->locale('id')->translatedFormat($format);

        if ($start && $end) {
            return "{$start} s.d. {$end}";
        }

        if ($start) {
            return "Mulai {$start}";
        }

        return "s.d. {$end}";
    }
}
