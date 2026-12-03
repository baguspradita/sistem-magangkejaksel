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
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('submission_categories')->cascadeOnDelete();
            $table->enum('status', [
                'draft',
                'diajukan',
                'perlu_perbaikan',
                'terverifikasi',
                'disetujui',
                'ditolak',
                'penempatan',
                'berlangsung',
                'selesai',
            ])->default('draft')->index();
            $table->text('keterangan_admin')->nullable();
            $table->string('cover_letter_number')->nullable();
            $table->date('cover_letter_date')->nullable();
            $table->text('motivation')->nullable();
            $table->text('research_abstract')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['period_id', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
