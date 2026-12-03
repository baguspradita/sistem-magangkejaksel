<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait GeneratesUniqueSlug
{
    /**
     * Boot the trait and register model lifecycle hooks.
     */
    public static function bootGeneratesUniqueSlug(): void
    {
        static::creating(function ($model) {
            if (blank($model->slug)) {
                $model->slug = static::generateUniqueSlug((string) $model->name);
            }
        });

        static::updating(function ($model) {
            if (blank($model->slug)) {
                $model->slug = static::generateUniqueSlug((string) $model->name, $model->getKey());
            }
        });
    }

    /**
     * Generate a unique slug based on source string with collision suffixing.
     */
    public static function generateUniqueSlug(string $source, mixed $ignoreId = null): string
    {
        $baseSlug = Str::slug($source);

        if (blank($baseSlug)) {
            $baseSlug = 'item';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (static::where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
