<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peserta Magang/PKL Non-Hukum dan SMA/SMK tidak punya Jaksa pembimbing; mereka hanya berputar
 * antarbidang dan ditempatkan manual oleh admin. Maka penempatan dicatat per bidang (kolom bidang)
 * dan jaksa_id boleh kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->string('bidang', 50)->nullable()->after('jaksa_id');
        });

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

    public function down(): void
    {
        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->dropColumn('bidang');
        });
    }
};
