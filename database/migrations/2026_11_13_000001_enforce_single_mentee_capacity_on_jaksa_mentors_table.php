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
        Schema::table('jaksa_mentors', function (Blueprint $table) {
            $table->integer('max_mentee_capacity')->default(1)->change();
        });

        DB::table('jaksa_mentors')
            ->where('max_mentee_capacity', '>', 1)
            ->update(['max_mentee_capacity' => 1]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jaksa_mentors', function (Blueprint $table) {
            $table->integer('max_mentee_capacity')->default(3)->change();
        });
    }
};
