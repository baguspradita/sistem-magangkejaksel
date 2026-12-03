<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'applicant_type',
    'jenjang_pendidikan',
    'birth_place',
    'birth_date',
    'gender',
    'address',
    'emergency_contact_name',
    'emergency_contact_phone',
    'institution_name',
    'nim_nisn',
    'faculty',
    'study_program',
    'semester',
    'gpa',
])]
class ApplicantProfile extends Model
{
    use HasFactory;

    public const TYPE_UMUM = 'umum';

    public const TYPE_MAHASISWA = 'mahasiswa';

    public const TYPE_SISWA_SMK = 'siswa_smk';

    public const JENJANG_OPTIONS = ['S1', 'D3', 'D4', 'SMA', 'SMK'];

    public const JENJANG_MAHASISWA = ['S1', 'D3', 'D4'];

    public const JENJANG_SISWA = ['SMA', 'SMK'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'birth_date' => 'date',
            'semester' => 'integer',
            'gpa' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getJenjangPendidikanAttribute(?string $value): ?string
    {
        if (! blank($value)) {
            return $value;
        }

        if ($this->applicant_type === self::TYPE_SISWA_SMK) {
            return 'SMK';
        }

        if ($this->applicant_type === self::TYPE_MAHASISWA) {
            return 'S1';
        }

        if ($this->applicant_type === self::TYPE_UMUM) {
            return null;
        }

        return null;
    }

    public function isAcademicComplete(): bool
    {
        $requiredAcademicFields = [
            'institution_name',
            'nim_nisn',
            'study_program',
        ];

        foreach ($requiredAcademicFields as $field) {
            if (blank($this->{$field})) {
                return false;
            }
        }

        $jenjang = $this->jenjang_pendidikan;
        if (blank($jenjang)) {
            return false;
        }

        if (in_array($jenjang, self::JENJANG_MAHASISWA, true) && blank($this->semester)) {
            return false;
        }

        return true;
    }

    public function isComplete(): bool
    {
        $requiredIdentityFields = [
            'birth_place',
            'birth_date',
            'gender',
            'address',
        ];

        foreach ($requiredIdentityFields as $field) {
            if (blank($this->{$field})) {
                return false;
            }
        }

        return $this->isAcademicComplete();
    }
}
