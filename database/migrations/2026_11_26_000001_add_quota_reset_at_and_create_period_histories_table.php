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
        if (Schema::hasTable('periods') && ! Schema::hasColumn('periods', 'quota_reset_at')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->timestamp('quota_reset_at')->nullable()->after('kuota_non_hukum_sma');
            });
        }

        if (! Schema::hasTable('period_histories')) {
            Schema::create('period_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
                $table->string('label', 100);
                $table->string('name');
                $table->string('slug')->nullable();
                $table->timestamp('registration_start_at')->nullable();
                $table->timestamp('registration_end_at')->nullable();
                $table->date('internship_start_date')->nullable();
                $table->date('internship_end_date')->nullable();
                $table->unsignedInteger('kuota_hukum')->default(25);
                $table->unsignedInteger('kuota_non_hukum_sma')->default(25);
                $table->unsignedInteger('filled_hukum')->default(0);
                $table->unsignedInteger('filled_non_hukum_sma')->default(0);
                $table->unsignedInteger('total_registrations')->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('reset_at');
                $table->foreignId('reset_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['period_id', 'reset_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('period_histories');

        if (Schema::hasTable('periods') && Schema::hasColumn('periods', 'quota_reset_at')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->dropColumn('quota_reset_at');
            });
        }
    }
};
