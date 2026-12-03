<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('registrations') && ! Schema::hasColumn('registrations', 'uuid')) {
            Schema::table('registrations', function (Blueprint $table): void {
                $table->uuid('uuid')->nullable()->after('id');
            });
        }

        if (Schema::hasTable('registration_documents') && ! Schema::hasColumn('registration_documents', 'uuid')) {
            Schema::table('registration_documents', function (Blueprint $table): void {
                $table->uuid('uuid')->nullable()->after('id');
            });
        }

        $this->backfillUuid('registrations');
        $this->backfillUuid('registration_documents');

        if (Schema::hasTable('registrations') && Schema::hasColumn('registrations', 'uuid')) {
            Schema::table('registrations', function (Blueprint $table): void {
                $table->uuid('uuid')->nullable(false)->unique()->change();
            });
        }

        if (Schema::hasTable('registration_documents') && Schema::hasColumn('registration_documents', 'uuid')) {
            Schema::table('registration_documents', function (Blueprint $table): void {
                $table->uuid('uuid')->nullable(false)->unique()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('registration_documents') && Schema::hasColumn('registration_documents', 'uuid')) {
            Schema::table('registration_documents', function (Blueprint $table): void {
                $table->dropUnique(['uuid']);
            });
            Schema::table('registration_documents', function (Blueprint $table): void {
                $table->dropColumn('uuid');
            });
        }

        if (Schema::hasTable('registrations') && Schema::hasColumn('registrations', 'uuid')) {
            Schema::table('registrations', function (Blueprint $table): void {
                $table->dropUnique(['uuid']);
            });
            Schema::table('registrations', function (Blueprint $table): void {
                $table->dropColumn('uuid');
            });
        }
    }

    private function backfillUuid(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'uuid')) {
            return;
        }

        DB::table($table)
            ->whereNull('uuid')
            ->select('id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table): void {
                foreach ($rows as $row) {
                    DB::table($table)
                        ->where('id', $row->id)
                        ->update(['uuid' => (string) Str::uuid()]);
                }
            });
    }
};
