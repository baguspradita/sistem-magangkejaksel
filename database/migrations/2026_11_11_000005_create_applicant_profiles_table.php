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
        Schema::create('applicant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->enum('applicant_type', ['mahasiswa', 'siswa_smk'])->default('mahasiswa');
            $table->char('nik', 16);
            $table->string('birth_place');
            $table->date('birth_date');
            $table->string('gender', 20);
            $table->text('address');
            $table->string('emergency_contact_name');
            $table->string('emergency_contact_phone');
            $table->string('institution_name');
            $table->string('nim_nisn');
            $table->string('faculty')->nullable();
            $table->string('study_program');
            $table->integer('semester')->default(1);
            $table->decimal('gpa', 3, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applicant_profiles');
    }
};
