<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'faculty',
    'kategori',
])]
class StudyProgram extends Model
{
    use HasFactory;

    public const KATEGORI_HUKUM = 'HUKUM';

    public const KATEGORI_NON_HUKUM = 'NON_HUKUM';

    public const KATEGORI_SMA_SMK = 'SMA_SMK';

    public const KATEGORI_LABELS = [
        self::KATEGORI_HUKUM => 'Rumpun Hukum (S1)',
        self::KATEGORI_NON_HUKUM => 'Non-Hukum (D3 - S1)',
        self::KATEGORI_SMA_SMK => 'Jurusan SMA / SMK',
    ];

    public static function categoryFromName(?string $name, ?string $faculty = null): string
    {
        $normalizedFaculty = strtolower(trim((string) $faculty));
        if ($normalizedFaculty !== '') {
            if (str_contains($normalizedFaculty, 'hukum')) {
                return self::KATEGORI_HUKUM;
            }

            if (! str_contains($normalizedFaculty, 'syariah')) {
                return self::KATEGORI_NON_HUKUM;
            }
        }

        $normalizedName = strtolower(trim((string) $name));
        if ($normalizedName === '') {
            return self::KATEGORI_NON_HUKUM;
        }

        if (str_contains($normalizedName, 'hukum')
            || str_contains($normalizedName, 'ahwal')
            || str_contains($normalizedName, 'jinayah')
            || str_contains($normalizedName, 'siyasah')) {
            return self::KATEGORI_HUKUM;
        }

        if (str_contains($normalizedName, 'syariah')) {
            $nonLawSyariahKeywords = [
                'ekonomi',
                'perbankan',
                'akuntansi',
                'manajemen',
                'bisnis',
                'asuransi',
                'keuangan',
                'pariwisata',
            ];

            foreach ($nonLawSyariahKeywords as $keyword) {
                if (str_contains($normalizedName, $keyword)) {
                    return self::KATEGORI_NON_HUKUM;
                }
            }

            return self::KATEGORI_HUKUM;
        }

        return self::KATEGORI_NON_HUKUM;
    }

    public function getKategoriAttribute(?string $value): string
    {
        if (! empty($value)) {
            return strtoupper($value);
        }

        $haystack = strtolower(($this->name ?? '').' '.($this->faculty ?? ''));
        if (str_contains($haystack, 'smk') || str_contains($haystack, 'kejuruan')) {
            return self::KATEGORI_SMA_SMK;
        }

        return self::categoryFromName($this->name, $this->faculty);
    }

    public function isDiplomaProgram(): bool
    {
        $haystack = ($this->name ?? '').' '.($this->faculty ?? '');

        return (bool) preg_match('/\b(d\s?-?\s?[1-4]|diploma|sarjana terapan)\b/i', $haystack);
    }

    public function getJenjangAttribute(): string
    {
        if ($this->kategori === 'SMA_SMK') {
            return 'SMA_SMK';
        }

        return $this->isDiplomaProgram() ? 'DIPLOMA' : 'S1';
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI_LABELS[$this->kategori] ?? $this->kategori;
    }

    public function submissionCategories(): BelongsToMany
    {
        return $this->belongsToMany(
            SubmissionCategory::class,
            'category_study_programs',
            'study_program_id',
            'category_id'
        )->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->submissionCategories();
    }

    public function practiceDetails(): HasMany
    {
        return $this->hasMany(RegistrationPracticeDetail::class, 'study_program_id');
    }
}
