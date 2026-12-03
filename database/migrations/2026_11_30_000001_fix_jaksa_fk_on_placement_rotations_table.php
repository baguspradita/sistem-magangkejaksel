<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memulihkan constraint nullOnDelete pada jaksa_id setelah tertimpa oleh migrasi 2026_11_19_100000
     * agar penghapusan Jaksa Pembimbing tetap menjaga histori penempatan alumni.
     */
    public function up(): void
    {
        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->dropForeign(['jaksa_id']);
        });

        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->unsignedBigInteger('jaksa_id')->nullable()->change();
        });

        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->foreign('jaksa_id')->references('id')->on('jaksa_mentors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->dropForeign(['jaksa_id']);
        });

        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->unsignedBigInteger('jaksa_id')->nullable()->change();
        });

        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->foreign('jaksa_id')->references('id')->on('jaksa_mentors')->cascadeOnDelete();
        });
    }
};
