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
        // Update the exercise type vocabulary: "strength" is now "weighted".
        DB::table('exercises')->where('exercise_type', 'strength')->update(['exercise_type' => 'weighted']);

        // Replace the multi-value "categories" JSON with a single "category" string.
        Schema::table('exercises', function (Blueprint $table) {
            $table->string('category')->nullable()->after('exercise_type');
        });

        DB::table('exercises')->select('id', 'categories')->orderBy('id')->get()->each(function ($exercise) {
            $categories = json_decode($exercise->categories ?? '[]', true) ?? [];
            $category = in_array('cardio', $categories, true) ? 'cardio' : 'strength';

            DB::table('exercises')->where('id', $exercise->id)->update(['category' => $category]);
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn('categories');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->json('categories')->nullable()->after('exercise_type');
        });

        DB::table('exercises')->select('id', 'category')->orderBy('id')->get()->each(function ($exercise) {
            $categories = [$exercise->category];

            DB::table('exercises')->where('id', $exercise->id)->update(['categories' => json_encode($categories)]);
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        DB::table('exercises')->where('exercise_type', 'weighted')->update(['exercise_type' => 'strength']);
    }
};
