<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registration_id',
    'jaksa_id',
    'department',
    'rotation_round',
    'start_date',
    'end_date',
    'status',
    'assignment_type',
    'notes',
    'assigned_by',
])]
class PlacementRotation extends Model
{
    use HasFactory;

    public const STATUS_LABELS = [
        'active' => 'Aktif',
        'completed' => 'Selesai',
    ];

    public function statusLabel(): string
    {
        if ($this->status === null || $this->status === '') {
            return '-';
        }

        return self::STATUS_LABELS[$this->status] ?? ucwords(str_replace('_', ' ', $this->status));
    }

    protected static function booted(): void
    {
        static::created(function (PlacementRotation $rotation): void {
            self::notifyActivePlacement($rotation, false);
        });

        static::updated(function (PlacementRotation $rotation): void {
            if (! $rotation->wasChanged(['status', 'jaksa_id', 'department', 'start_date', 'end_date', 'rotation_round'])) {
                return;
            }

            self::notifyActivePlacement($rotation, true);
        });
    }

    private static function notifyActivePlacement(PlacementRotation $rotation, bool $isInPlaceUpdate): void
    {
        if ($rotation->status !== 'active') {
            return;
        }

        $registration = $rotation->relationLoaded('registration')
            ? $rotation->registration
            : $rotation->registration()->with('category')->first();

        if (! $registration || ! in_array($registration->status, ['penempatan', 'berlangsung'], true)) {
            return;
        }

        $registration->loadMissing('category');

        ApplicantNotification::notifyPlacementRotation($rotation, $registration, $isInPlaceUpdate);
    }

    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'jaksa_id' => 'integer',
            'rotation_round' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'assigned_by' => 'integer',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function jaksa(): BelongsTo
    {
        return $this->belongsTo(JaksaMentor::class, 'jaksa_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by')->withTrashed();
    }

    public function getDepartmentAttribute(?string $value): ?string
    {
        if ($value !== null && $value !== '') {
            return $value;
        }

        return $this->jaksa?->department;
    }

    public function departmentLabel(): ?string
    {
        $dept = $this->department;
        if (! $dept) {
            return null;
        }

        return Department::resolveLabel($dept, JaksaMentor::DEPARTMENTS)
            ?? ucwords(str_replace(['_', '-'], ' ', $dept));
    }

    public function getDepartmentLabelAttribute(): ?string
    {
        return $this->departmentLabel();
    }

    public function getDaysRemainingAttribute(): int
    {
        if ($this->status !== 'active') {
            return 0;
        }

        $today = now()->startOfDay();
        $end = $this->end_date ? $this->end_date->copy()->startOfDay() : $today;

        return (int) $today->diffInDays($end, false);
    }

    public function formattedPeriod(): ?string
    {
        if (! $this->start_date && ! $this->end_date) {
            return null;
        }

        $start = $this->start_date?->copy()->locale('id')->translatedFormat('d M Y');
        $end = $this->end_date?->copy()->locale('id')->translatedFormat('d M Y');

        if ($start && $end) {
            return "{$start} - {$end}";
        }

        return $start ?? $end;
    }
}
