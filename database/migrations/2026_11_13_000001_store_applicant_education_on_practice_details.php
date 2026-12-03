<?php

use App\Models\StudyProgram;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_practice_details', function (Blueprint $table): void {
            $table->string('study_program')->nullable();
            $table->string('faculty')->nullable();
            $table->string('study_program_category', 20)->nullable();
        });

        $details = DB::table('registration_practice_details as practice')
            ->join('registrations', 'registrations.id', '=', 'practice.registration_id')
            ->leftJoin('study_programs', 'study_programs.id', '=', 'practice.study_program_id')
            ->leftJoin('applicant_profiles', 'applicant_profiles.user_id', '=', 'registrations.user_id')
            ->get([
                'practice.id',
                'study_programs.name as catalog_program',
                'study_programs.faculty as catalog_faculty',
                'study_programs.kategori as catalog_category',
                'applicant_profiles.study_program as profile_program',
                'applicant_profiles.faculty as profile_faculty',
            ]);

        foreach ($details as $detail) {
            $program = $detail->profile_program ?: $detail->catalog_program;
            $faculty = $detail->profile_faculty ?: $detail->catalog_faculty;
            $category = $detail->profile_program
                ? StudyProgram::categoryFromName($detail->profile_program)
                : (($detail->catalog_category ?? null) === 'HUKUM'
                    ? 'HUKUM'
                    : StudyProgram::categoryFromName($program));

            DB::table('registration_practice_details')
                ->where('id', $detail->id)
                ->update([
                    'study_program' => $program,
                    'faculty' => $faculty,
                    'study_program_category' => $category,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('registration_practice_details', function (Blueprint $table): void {
            $table->dropColumn(['study_program', 'faculty', 'study_program_category']);
        });
    }
};
