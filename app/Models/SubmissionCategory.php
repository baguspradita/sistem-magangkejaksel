<?php

namespace App\Models;

use App\Models\Concerns\GeneratesUniqueSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'required_document_items',
    'has_abstract',
    'is_active',
    'sort_order',
])]
class SubmissionCategory extends Model
{
    use GeneratesUniqueSlug;
    use HasFactory;

    public const SLUG_MAGANG_HUKUM = 'magang-hukum';

    public const SLUG_MAGANG_NON_HUKUM = 'magang-pkl-non-hukum';

    public const SLUG_PENELITIAN = 'penelitian';

    public const SLUG_PENKUM_LUHKUM = 'penkum-luhkum';

    public const SLUG_PENGADILAN_SEMU = 'pengadilan-semu';

    public const MAGANG_SLUGS = [
        self::SLUG_MAGANG_HUKUM,
        self::SLUG_MAGANG_NON_HUKUM,
    ];

    public const LEGACY_MAGANG_SLUGS = [
        'magang-pkl',
        'magang-reguler',
        'pkl-smk',
    ];

    public const ACTIVITY_SLUGS = [
        self::SLUG_PENELITIAN,
        self::SLUG_PENKUM_LUHKUM,
        self::SLUG_PENGADILAN_SEMU,
    ];

    public const LEGACY_ACTIVITY_SLUGS = [
        'penelitian-riset',
        'studi-lapangan',
    ];

    public const MAX_MAGANG_QUOTA = 25;

    public static function allActivitySlugs(): array
    {
        return array_merge(self::ACTIVITY_SLUGS, self::LEGACY_ACTIVITY_SLUGS);
    }

    public function isPractice(): bool
    {
        return $this->isPracticeCategory()
            || str_contains((string) $this->slug, 'magang')
            || str_contains((string) $this->slug, 'pkl');
    }

    public function scopePractice(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereIn('slug', array_merge(self::MAGANG_SLUGS, self::LEGACY_MAGANG_SLUGS))
                ->orWhere('slug', 'like', '%magang%')
                ->orWhere('slug', 'like', '%pkl%');
        });
    }

    protected function casts(): array
    {
        return [
            'required_document_items' => 'array',
            'has_abstract' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Mengembalikan daftar rincian berkas persyaratan yang sudah dibersihkan.
     *
     * @return list<string>
     */
    public function requiredDocumentItems(): array
    {
        $items = $this->required_document_items;
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter(
            array_map(
                fn (mixed $item): string => is_scalar($item) ? trim((string) $item) : '',
                $items
            ),
            fn (string $item): bool => $item !== ''
        ));
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(Quota::class, 'category_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'category_id');
    }

    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(
            StudyProgram::class,
            'category_study_programs',
            'category_id',
            'study_program_id'
        )->withTimestamps();
    }

    public function documentTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            DocumentType::class,
            'category_documents',
            'category_id',
            'document_type_id'
        )->withPivot('is_required')->withTimestamps();
    }

    public function isMagangHukum(): bool
    {
        return $this->slug === self::SLUG_MAGANG_HUKUM;
    }

    public function isMagangNonHukum(): bool
    {
        return $this->slug === self::SLUG_MAGANG_NON_HUKUM;
    }

    public function isPenelitian(): bool
    {
        return $this->slug === self::SLUG_PENELITIAN;
    }

    public function isPenkumLuhkum(): bool
    {
        return $this->slug === self::SLUG_PENKUM_LUHKUM;
    }

    public function isPengadilanSemu(): bool
    {
        return $this->slug === self::SLUG_PENGADILAN_SEMU;
    }

    public function requiresPeriod(): bool
    {
        return $this->isPractice();
    }

    public function hasQuotaLimit(): bool
    {
        return $this->isPractice();
    }

    public function isUnlimitedQuota(): bool
    {
        return ! $this->hasQuotaLimit();
    }

    public function isPracticeCategory(): bool
    {
        return in_array($this->slug, array_merge(self::MAGANG_SLUGS, self::LEGACY_MAGANG_SLUGS), true);
    }

    public function isActivityCategory(): bool
    {
        return in_array($this->slug, self::allActivitySlugs(), true);
    }

    public function maxPoolQuota(): ?int
    {
        return in_array($this->slug, self::MAGANG_SLUGS, true)
            ? self::MAX_MAGANG_QUOTA
            : null;
    }
}
