<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menyesuaikan tabel landing page dengan ERD: PROGRAM_STUDI dan PROGRAM_MAGANG.
// Tabel versi awal (kategoris, program_studis, program_magangs) dihapus.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('program_magangs');
        Schema::dropIfExists('program_studis');
        Schema::dropIfExists('kategoris');

        Schema::create('program_studi', function (Blueprint $t) {
            $t->id('id_prodi');
            $t->string('nama_prodi', 100);
            $t->enum('jenjang', ['S1', 'D3', 'D4', 'SMA', 'SMK']);
            $t->enum('kategori', ['HUKUM', 'NON_HUKUM', 'SMA']);
        });

        Schema::create('program_magang', function (Blueprint $t) {
            $t->id('id_program');
            $t->enum('jenis_program', ['MAGANG', 'PKL']);
            $t->date('periode_mulai');      // periode penerimaan
            $t->date('periode_selesai');
            $t->date('jadwal_mulai');       // jadwal kegiatan
            $t->date('jadwal_selesai');
            $t->unsignedInteger('kuota_hukum')->default(25);
            $t->unsignedInteger('kuota_non_hukum_sma')->default(25); // Non-Hukum + SMA/SMK gabungan
            $t->enum('status_periode', ['DIBUKA', 'DITUTUP'])->default('DITUTUP');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_magang');
        Schema::dropIfExists('program_studi');
    }
};
