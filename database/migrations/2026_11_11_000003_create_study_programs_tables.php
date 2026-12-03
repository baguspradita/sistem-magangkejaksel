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
        Schema::create('study_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('faculty')->nullable();
            $table->timestamps();
        });

        Schema::create('category_study_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('submission_categories')->cascadeOnDelete();
            $table->foreignId('study_program_id')->constrained('study_programs')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['category_id', 'study_program_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_study_programs');
        Schema::dropIfExists('study_programs');
    }
};
