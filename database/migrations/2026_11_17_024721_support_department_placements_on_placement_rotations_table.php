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
        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->dropForeign(['jaksa_id']);
        });

        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->unsignedBigInteger('jaksa_id')->nullable()->change();
            $table->foreign('jaksa_id')->references('id')->on('jaksa_mentors')->nullOnDelete();
            $table->string('department', 50)->nullable()->index()->after('jaksa_id');
        });

        $mentorDepartments = DB::table('jaksa_mentors')->pluck('department', 'id');
        $rotations = DB::table('placement_rotations')->whereNotNull('jaksa_id')->get(['id', 'jaksa_id']);

        foreach ($rotations as $rotation) {
            $dept = $mentorDepartments[$rotation->jaksa_id] ?? null;
            if ($dept !== null) {
                DB::table('placement_rotations')
                    ->where('id', $rotation->id)
                    ->update(['department' => $dept]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->dropForeign(['jaksa_id']);
            $table->dropIndex(['department']);
            $table->dropColumn('department');
        });

        DB::table('placement_rotations')->whereNull('jaksa_id')->delete();

        Schema::table('placement_rotations', function (Blueprint $table) {
            $table->unsignedBigInteger('jaksa_id')->nullable(false)->change();
            $table->foreign('jaksa_id')->references('id')->on('jaksa_mentors')->cascadeOnDelete();
        });
    }
};
