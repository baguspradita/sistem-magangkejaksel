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
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->dateTime('registration_start_at');
            $table->dateTime('registration_end_at');
            $table->date('internship_start_date');
            $table->date('internship_end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('submission_categories')->cascadeOnDelete();
            $table->integer('capacity')->default(0);
            $table->integer('filled')->default(0);
            $table->timestamps();

            $table->unique(['period_id', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotas');
        Schema::dropIfExists('periods');
    }
};
