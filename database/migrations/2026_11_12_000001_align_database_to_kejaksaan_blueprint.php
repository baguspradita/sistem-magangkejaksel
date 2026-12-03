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
        // 1. Update tabel jaksa_mentors: kolom department menjadi string/enum yang mendukung pidum, pidsus, datun, intel, barang_bukti
        Schema::table('jaksa_mentors', function (Blueprint $table) {
            $table->string('department', 50)->change();
        });

        // Update data existing jika ada seksi lama
        DB::table('jaksa_mentors')->where('department', 'intelijen')->update(['department' => 'intel']);
        DB::table('jaksa_mentors')->where('department', 'pembinaan')->update(['department' => 'barang_bukti']);

        // 2. Update tabel periods: tambahkan kolom kuota_hukum & kuota_non_hukum_sma (default 25)
        Schema::table('periods', function (Blueprint $table) {
            $table->integer('kuota_hukum')->default(25)->after('is_active');
            $table->integer('kuota_non_hukum_sma')->default(25)->after('kuota_hukum');
        });

        // 3. Tabel registration_practice_details (DETAIL_PRAKTIK Kejaksaan)
        Schema::create('registration_practice_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('study_program_id')->nullable()->constrained('study_programs')->nullOnDelete();
            $table->enum('jenis_program', ['MAGANG', 'PKL']);
            $table->string('asal_instansi');
            $table->string('semester')->nullable();
            $table->integer('jumlah_peserta')->default(1);
            $table->text('tujuan')->nullable();
            $table->timestamps();
        });

        // 4. Tabel registration_activity_details (DETAIL_KEGIATAN Kejaksaan)
        Schema::create('registration_activity_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->enum('jenis_kegiatan', ['PENELITIAN', 'PENKUM_LUHKUM', 'PENGADILAN_SEMU']);
            $table->string('judul_kegiatan');
            $table->text('deskripsi_kegiatan')->nullable();
            $table->date('tanggal_pelaksanaan')->nullable();
            $table->integer('jumlah_peserta')->default(1);
            $table->string('asal_instansi');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_activity_details');
        Schema::dropIfExists('registration_practice_details');

        Schema::table('periods', function (Blueprint $table) {
            $table->dropColumn(['kuota_hukum', 'kuota_non_hukum_sma']);
        });

        DB::table('jaksa_mentors')->where('department', 'intel')->update(['department' => 'intelijen']);
        DB::table('jaksa_mentors')->where('department', 'barang_bukti')->update(['department' => 'pembinaan']);

        Schema::table('jaksa_mentors', function (Blueprint $table) {
            $table->enum('department', ['pidum', 'pidsus', 'datun', 'intelijen', 'pembinaan'])->change();
        });
    }
};
