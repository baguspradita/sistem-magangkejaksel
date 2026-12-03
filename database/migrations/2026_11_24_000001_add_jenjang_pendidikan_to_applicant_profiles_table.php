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
            if (! Schema::hasColumn('applicant_profiles', 'jenjang_pendidikan')) {
                Schema::table('applicant_profiles', function (Blueprint $table) {
                    $table->string('jenjang_pendidikan', 10)->nullable()->after('applicant_type');
                });
            }

            if (Schema::hasColumn('applicant_profiles', 'semester')) {
                Schema::table('applicant_profiles', function (Blueprint $table) {
                    $table->integer('semester')->nullable()->default(1)->change();
                });
            }

            DB::table('applicant_profiles')
                ->whereNull('jenjang_pendidikan')
                ->where('applicant_type', 'siswa_smk')
                ->update(['jenjang_pendidikan' => 'SMK']);

            DB::table('applicant_profiles')
                ->whereNull('jenjang_pendidikan')
                ->where('applicant_type', 'mahasiswa')
                ->update(['jenjang_pendidikan' => 'S1']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('applicant_profiles')) {
            if (Schema::hasColumn('applicant_profiles', 'jenjang_pendidikan')) {
                Schema::table('applicant_profiles', function (Blueprint $table) {
                    $table->dropColumn('jenjang_pendidikan');
                });
            }

            if (Schema::hasColumn('applicant_profiles', 'semester')) {
                DB::table('applicant_profiles')
                    ->whereNull('semester')
                    ->update(['semester' => 1]);

                Schema::table('applicant_profiles', function (Blueprint $table) {
                    $table->integer('semester')->default(1)->nullable(false)->change();
                });
            }
        }
    }
};
