<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('applicant_profiles')) {
            Schema::table('applicant_profiles', function (Blueprint $table) {
                $table->string('applicant_type', 30)->default('umum')->change();
                $table->char('nik', 16)->nullable()->change();
                $table->string('institution_name')->nullable()->change();
                $table->string('nim_nisn')->nullable()->change();
                $table->string('study_program')->nullable()->change();
                $table->integer('semester')->nullable()->default(null)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('applicant_profiles')) {
            DB::table('applicant_profiles')
                ->whereNotIn('applicant_type', ['mahasiswa', 'siswa_smk'])
                ->update(['applicant_type' => 'mahasiswa']);

            DB::table('applicant_profiles')->whereNull('nik')->update(['nik' => '0000000000000000']);
            DB::table('applicant_profiles')->whereNull('institution_name')->update(['institution_name' => '']);
            DB::table('applicant_profiles')->whereNull('nim_nisn')->update(['nim_nisn' => '']);
            DB::table('applicant_profiles')->whereNull('study_program')->update(['study_program' => '']);
            DB::table('applicant_profiles')->whereNull('semester')->update(['semester' => 1]);

            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE `applicant_profiles` MODIFY COLUMN `applicant_type` ENUM('mahasiswa', 'siswa_smk') NOT NULL DEFAULT 'mahasiswa'");
            } else {
                Schema::table('applicant_profiles', function (Blueprint $table) {
                    $table->string('applicant_type', 30)->default('mahasiswa')->change();
                });
            }

            Schema::table('applicant_profiles', function (Blueprint $table) {
                $table->char('nik', 16)->nullable(false)->change();
                $table->string('institution_name')->nullable(false)->change();
                $table->string('nim_nisn')->nullable(false)->change();
                $table->string('study_program')->nullable(false)->change();
                $table->integer('semester')->nullable()->default(1)->change();
            });
        }
    }
};
