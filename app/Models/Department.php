<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'slug',
    'name',
    'abbreviation',
    'description',
    'target_quota',
    'is_active',
    'sort_order',
])]
class Department extends Model
{
    use HasFactory;

    protected $attributes = [
        'target_quota' => 0,
    ];

    protected static function booted(): void
    {
        $invalidateSlugLabelMap = static function (): void {
            if (app()->bound('request')) {
                request()->attributes->remove('departments.slug_label_map');
            }
        };

        static::saved($invalidateSlugLabelMap);
        static::deleted($invalidateSlugLabelMap);
    }

    protected function casts(): array
    {
        return [
            'target_quota' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Petakan key 'code' ke 'slug' saat mass assignment untuk kompatibilitas kode lama.
     *
     * @param  array<string, mixed>  $attributes
     * @return $this
     */
    public function fill(array $attributes)
    {
        if (array_key_exists('code', $attributes) && ! array_key_exists('slug', $attributes)) {
            $attributes['slug'] = $attributes['code'];
            unset($attributes['code']);
        }

        return parent::fill($attributes);
    }

    public function getCodeAttribute(): ?string
    {
        return $this->slug;
    }

    public function setCodeAttribute(?string $value): void
    {
        $this->slug = $value;
    }

    public function placementRotations(): HasMany
    {
        return $this->hasMany(PlacementRotation::class, 'department', 'slug');
    }

    public function activePlacementRotations(): HasMany
    {
        return $this->hasMany(PlacementRotation::class, 'department', 'slug')
            ->where('status', 'active');
    }

    public function getDisplayNameAttribute(): string
    {
        if (filled($this->abbreviation)) {
            return "{$this->name} ({$this->abbreviation})";
        }

        return $this->name;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->latest('id');
    }

    /**
     * Peta label tampilan bidang [strtolower(slug) => display_name] yang di-cache per HTTP request.
     *
     * @return array<string, string>
     */
    public static function cachedSlugLabelMap(): array
    {
        $cacheKey = 'departments.slug_label_map';
        $hasRequest = app()->bound('request');

        if ($hasRequest && request()->attributes->has($cacheKey)) {
            return request()->attributes->get($cacheKey);
        }

        $map = [];
        if (Schema::hasTable('departments')) {
            foreach (self::query()->get(['slug', 'name', 'abbreviation']) as $department) {
                $slug = strtolower((string) $department->slug);
                if ($slug !== '') {
                    $map[$slug] = $department->display_name;
                }
            }
        }

        if ($hasRequest) {
            request()->attributes->set($cacheKey, $map);
        }

        return $map;
    }

    /**
     * Daftar opsi bidang aktif [slug => name] dengan fallback ke JaksaMentor::DEPARTMENTS.
     *
     * @return array<string, string>
     */
    public static function activeOptionsWithFallback(): array
    {
        if (Schema::hasTable('departments')) {
            $departments = self::active()->pluck('name', 'slug')->toArray();

            if (! empty($departments)) {
                return $departments;
            }
        }

        return JaksaMentor::DEPARTMENTS;
    }

    /**
     * Selesaikan label tampilan bidang terpusat (O(1) via cachedSlugLabelMap) dengan dukungan
     * alias slug legacy dan fallback peta label opsional (mis. JaksaMentor/ReportController).
     *
     * @param  array<string, string>  $legacyFallbacks
     */
    public static function resolveLabel(?string $slug, array $legacyFallbacks = []): ?string
    {
        $normalized = trim((string) $slug);
        if ($normalized === '') {
            return null;
        }

        $lowercase = strtolower($normalized);
        $lookupSlugs = $normalized === $lowercase
            ? self::matchingSlugs($normalized)
            : array_values(array_unique(array_merge(
                self::matchingSlugs($normalized),
                self::matchingSlugs($lowercase),
            )));

        foreach ($lookupSlugs as $candidate) {
            if (isset($legacyFallbacks[$candidate])) {
                return $legacyFallbacks[$candidate];
            }
        }

        $slugLabelMap = self::cachedSlugLabelMap();

        foreach ($lookupSlugs as $candidate) {
            $lowerCandidate = strtolower($candidate);
            if (isset($slugLabelMap[$lowerCandidate])) {
                return $slugLabelMap[$lowerCandidate];
            }
        }

        return null;
    }

    /**
     * Kembalikan variasi slug/kode yang ekuivalen untuk keperluan lookup & filter kompatibel data lama.
     *
     * @return array<int, string>
     */
    public static function matchingSlugs(string $slug): array
    {
        return match ($slug) {
            'barang-bukti', 'barang_bukti' => ['barang-bukti', 'barang_bukti'],
            'intel', 'intelijen' => ['intel', 'intelijen'],
            default => [$slug],
        };
    }

    /**
     * Perluas daftar slug bidang aktif dengan alias kompatibilitas lama (barang_bukti, intelijen).
     *
     * @param  array<int, string>  $slugs
     * @return array<int, string>
     */
    public static function expandSlugAliases(array $slugs): array
    {
        if (in_array('intel', $slugs, true)) {
            $slugs[] = 'intelijen';
        }

        if (in_array('intelijen', $slugs, true)) {
            $slugs[] = 'intel';
        }

        if (in_array('barang-bukti', $slugs, true)) {
            $slugs[] = 'barang_bukti';
        }

        if (in_array('barang_bukti', $slugs, true)) {
            $slugs[] = 'barang-bukti';
        }

        return array_values(array_unique($slugs));
    }
}
