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
        // 1. Detach any jaksa_mentors.user_id pointing to users whose role is 'jaksa' or 'pimpinan'
        $legacyUserIds = DB::table('users')
            ->whereIn('role', ['jaksa', 'pimpinan'])
            ->pluck('id');

        if ($legacyUserIds->isNotEmpty()) {
            DB::table('jaksa_mentors')
                ->whereIn('user_id', $legacyUserIds)
                ->update(['user_id' => null]);

            // Nullify nullable FKs pointing to legacy users
            DB::table('registration_documents')
                ->whereIn('verified_by', $legacyUserIds)
                ->update(['verified_by' => null]);

            DB::table('placement_rotations')
                ->whereIn('assigned_by', $legacyUserIds)
                ->update(['assigned_by' => null]);

            // Safely delete legacy jaksa and pimpinan users
            DB::table('users')
                ->whereIn('id', $legacyUserIds)
                ->delete();
        }

        // 2. Restrict users.role enum to ['admin', 'pemohon']
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'pemohon') NOT NULL DEFAULT 'pemohon'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('pemohon')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'pimpinan', 'jaksa', 'pemohon') NOT NULL DEFAULT 'pemohon'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('pemohon')->change();
            });
        }
    }
};
