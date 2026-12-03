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
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('max_size_kb')->default(2048);
            $table->string('allowed_extensions')->default('pdf,jpg,jpeg,png');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('category_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('submission_categories')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->cascadeOnDelete();
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->unique(['category_id', 'document_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_documents');
        Schema::dropIfExists('document_types');
    }
};
