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
        if (Schema::hasTable('departments') && ! Schema::hasColumn('departments', 'target_quota')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->unsignedInteger('target_quota')->default(0)->after('description');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'target_quota')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropColumn('target_quota');
            });
        }
    }
};
