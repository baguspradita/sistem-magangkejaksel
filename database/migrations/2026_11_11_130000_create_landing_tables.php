<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategoris', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->text('deskripsi')->nullable();
            $t->unsignedInteger('kuota')->default(0);
            $t->unsignedInteger('terisi')->default(0); // nanti bisa diganti hitungan dari tabel pendaftaran
            $t->timestamps();
        });

        Schema::create('program_studis', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        // Pengaturan umum landing page (status, periode, gambar, kontak) dalam bentuk kunci-nilai
        Schema::create('pengaturans', function (Blueprint $t) {
            $t->id();
            $t->string('kunci')->unique();
            $t->text('nilai')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturans');
        Schema::dropIfExists('program_studis');
        Schema::dropIfExists('kategoris');
    }
};
