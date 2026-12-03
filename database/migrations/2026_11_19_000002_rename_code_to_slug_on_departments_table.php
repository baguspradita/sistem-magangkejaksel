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
        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'code') && ! Schema::hasColumn('departments', 'slug')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->renameColumn('code', 'slug');
            });
        }

        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'slug')) {
            if (DB::table('departments')->where('slug', 'barang-bukti')->exists()) {
                DB::table('departments')->where('slug', 'barang_bukti')->delete();
            } else {
                DB::table('departments')
                    ->where('slug', 'barang_bukti')
                    ->update(['slug' => 'barang-bukti']);
            }
        }

        if (Schema::hasTable('placement_rotations') && Schema::hasColumn('placement_rotations', 'department')) {
            DB::table('placement_rotations')
                ->where('department', 'barang_bukti')
                ->update(['department' => 'barang-bukti']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('placement_rotations') && Schema::hasColumn('placement_rotations', 'department')) {
            DB::table('placement_rotations')
                ->where('department', 'barang-bukti')
                ->update(['department' => 'barang_bukti']);
        }

        if (Schema::hasTable('departments') && Schema::hasColumn('departments', 'slug') && ! Schema::hasColumn('departments', 'code')) {
            if (DB::table('departments')->where('slug', 'barang_bukti')->exists()) {
                DB::table('departments')->where('slug', 'barang-bukti')->delete();
            } else {
                DB::table('departments')
                    ->where('slug', 'barang-bukti')
                    ->update(['slug' => 'barang_bukti']);
            }

            Schema::table('departments', function (Blueprint $table) {
                $table->renameColumn('slug', 'code');
            });
        }
    }
};
