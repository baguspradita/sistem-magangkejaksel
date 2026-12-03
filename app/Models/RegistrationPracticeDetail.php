<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registration_id',
    'study_program_id',
    'study_program',
    'faculty',
    'study_program_category',
    'jenis_program',
    'asal_instansi',
    'semester',
    'jumlah_peserta',
    'tujuan',
])]
class RegistrationPracticeDetail extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'registration_id' => 'integer',
            'study_program_id' => 'integer',
            'jumlah_peserta' => 'integer',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function quotaCategory(): string
    {
        if ($this->study_program_category !== null) {
            return strtoupper($this->study_program_category) === 'HUKUM' ? 'HUKUM' : 'NON_HUKUM';
        }

        if ($this->studyProgram) {
            return $this->studyProgram->kategori === 'HUKUM' ? 'HUKUM' : 'NON_HUKUM';
        }

        $programName = $this->study_program;
        $faculty = $this->faculty;
        if (blank($programName)) {
            $programName = $this->registration?->applicantProfile?->study_program;
            $faculty = $faculty ?? $this->registration?->applicantProfile?->faculty;
        }

        return StudyProgram::categoryFromName($programName, $faculty);
    }
}
