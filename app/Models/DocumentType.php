<?php

namespace App\Models;

use App\Models\Concerns\GeneratesUniqueSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'max_size_kb',
    'allowed_extensions',
    'is_active',
])]
class DocumentType extends Model
{
    use GeneratesUniqueSlug;
    use HasFactory;

    public const SLUG_DOKUMEN_PERSYARATAN = 'dokumen-persyaratan';

    public const SLUG_KRS_SEMESTER_5 = 'krs-semester-5';

    protected function casts(): array
    {
        return [
            'max_size_kb' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function normalizedAllowedExtensions(): array
    {
        return collect(explode(',', strtolower((string) $this->allowed_extensions)))
            ->map(fn (string $extension): string => ltrim(trim($extension), '.'))
            ->filter(fn (string $extension): bool => preg_match('/^[a-z0-9]{1,10}$/', $extension) === 1)
            ->unique()
            ->values()
            ->all();
    }

    public function acceptAttribute(): string
    {
        return collect($this->normalizedAllowedExtensions())
            ->map(fn (string $extension): string => '.'.$extension)
            ->implode(',');
    }

    public function formattedAllowedExtensions(): string
    {
        return collect($this->normalizedAllowedExtensions())
            ->map(fn (string $extension): string => strtoupper($extension))
            ->implode(', ');
    }

    public function formattedMaxSize(): string
    {
        $maxSizeKb = (int) $this->max_size_kb;
        if ($maxSizeKb < 1024) {
            return "{$maxSizeKb} KB";
        }

        return number_format($maxSizeKb / 1024, 1).' MB';
    }

    /**
     * Memecah deskripsi multi-baris menjadi daftar item bersih tanpa awalan bullet.
     *
     * @return list<string>
     */
    public function descriptionItems(): array
    {
        $rawDescription = trim((string) $this->description);
        if ($rawDescription === '') {
            return [];
        }

        $lines = preg_split('/\R/u', $rawDescription) ?: [];
        $items = [];

        foreach ($lines as $line) {
            // Hapus awalan bullet/penomoran (termasuk baris bullet kosong di akhir input setelah TrimStrings)
            $cleaned = preg_replace('/^\h*(?:(?:[-*–—]+|\d+[.)])(?:\h+|$)|•\h*)/u', '', (string) $line) ?? (string) $line;
            $cleaned = trim($cleaned);

            if ($cleaned !== '') {
                $items[] = $cleaned;
            }
        }

        return $items;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            SubmissionCategory::class,
            'category_documents',
            'document_type_id',
            'category_id'
        )->withPivot('is_required')->withTimestamps();
    }

    public function registrationDocuments(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }
}
