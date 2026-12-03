<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'nip',
    'name',
    'department',
    'max_mentee_capacity',
    'is_active',
])]
class JaksaMentor extends Model
{
    use HasFactory;

    public const MAX_MENTEE_CAPACITY = 1;

    public const DEPARTMENTS = [
        'pidum' => 'Seksi Tindak Pidana Umum (Pidum)',
        'pidsus' => 'Seksi Tindak Pidana Khusus (Pidsus)',
        'datun' => 'Seksi Perdata dan Tata Usaha Negara (Datun)',
        'intel' => 'Seksi Intelijen',
        'barang_bukti' => 'Seksi Pengelolaan Barang Bukti & Barang Rampasan (PB3R)',
        'pembinaan' => 'Subbagian Pembinaan',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'max_mentee_capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function departmentRecord(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department', 'slug');
    }

    public function rotations(): HasMany
    {
        return $this->hasMany(PlacementRotation::class, 'jaksa_id');
    }

    public function activeRotations(): HasMany
    {
        return $this->hasMany(PlacementRotation::class, 'jaksa_id')->where('status', 'active');
    }

    public function getDepartmentLabelAttribute(): string
    {
        $dept = $this->department;
        if (! filled($dept)) {
            return '';
        }

        return Department::resolveLabel($dept, self::DEPARTMENTS)
            ?? ucwords(str_replace(['_', '-'], ' ', $dept));
    }

    public function getCurrentMenteesCountAttribute(): int
    {
        if (isset($this->attributes['active_mentees_count'])) {
            return (int) $this->attributes['active_mentees_count'];
        }

        return $this->relationLoaded('activeRotations')
            ? $this->activeRotations->count()
            : $this->activeRotations()->count();
    }

    public function getRemainingCapacityAttribute(): int
    {
        $effectiveCapacity = min(self::MAX_MENTEE_CAPACITY, max(0, (int) $this->max_mentee_capacity));

        return max(0, $effectiveCapacity - $this->current_mentees_count);
    }
}
