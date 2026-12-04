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
        Schema::table('exercise_routine', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0);
        });

        $routineIds = DB::table('exercise_routine')
            ->distinct()
            ->pluck('routine_id');

        foreach ($routineIds as $routineId) {
            $exerciseIds = DB::table('exercise_routine')
                ->where('routine_id', $routineId)
                ->orderBy('exercise_id')
                ->pluck('exercise_id');

            foreach ($exerciseIds as $position => $exerciseId) {
                DB::table('exercise_routine')
                    ->where('routine_id', $routineId)
                    ->where('exercise_id', $exerciseId)
                    ->update(['position' => $position]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exercise_routine', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
