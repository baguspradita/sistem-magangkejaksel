<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_magangs', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('jenis_program')->default('Magang/PKL');
            $t->date('penerimaan_mulai')->nullable();
            $t->date('penerimaan_selesai')->nullable();
            $t->date('kegiatan_mulai')->nullable();
            $t->date('kegiatan_selesai')->nullable();
            $t->unsignedInteger('kuota_hukum')->default(25);      // kategori Hukum
            $t->unsignedInteger('kuota_non_hukum')->default(25);  // Non-Hukum + SMA/SMK (gabungan)
            // Sementara disimpan di sini. Nanti ganti dengan hitungan dari tabel PENGAJUAN.
            $t->unsignedInteger('terisi_hukum')->default(0);
            $t->unsignedInteger('terisi_non_hukum')->default(0);
            $t->string('status')->default('DIBUKA');              // DIBUKA / DITUTUP
            $t->timestamps();
        });

        // Versi awal memakai tabel kategoris; sekarang diganti program_magangs sesuai ERD
        Schema::dropIfExists('kategoris');
    }

    public function down(): void
    {
        Schema::dropIfExists('program_magangs');
    }
};
