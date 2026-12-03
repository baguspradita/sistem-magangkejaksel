<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('applicant_profiles') && Schema::hasColumn('applicant_profiles', 'nik')) {
            Schema::table('applicant_profiles', function (Blueprint $table) {
                $table->dropColumn('nik');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('applicant_profiles') && ! Schema::hasColumn('applicant_profiles', 'nik')) {
            Schema::table('applicant_profiles', function (Blueprint $table) {
                $table->char('nik', 16)->nullable()->after('applicant_type');
            });
        }
    }
};
