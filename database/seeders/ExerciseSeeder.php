<?php

namespace Database\Seeders;

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExerciseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the exercise catalog with representative entries.
     */
    public function run(): void
    {
        $exercises = [
            [
                'name' => 'Bench Press',
                'description' => 'Barbell horizontal press on a flat bench.',
                'exercise_type' => ExerciseType::Strength,
                'categories' => [ExerciseCategory::Chest, ExerciseCategory::Triceps],
                'track_options' => [ExerciseTrackOption::Reps],
            ],
            [
                'name' => 'Pull-Up',
                'description' => 'Bodyweight vertical pulling movement.',
                'exercise_type' => ExerciseType::Bodyweight,
                'categories' => [ExerciseCategory::Lats, ExerciseCategory::Biceps],
                'track_options' => [ExerciseTrackOption::Reps],
            ],
            [
                'name' => 'Squat',
                'description' => 'Barbell back squat.',
                'exercise_type' => ExerciseType::Strength,
                'categories' => [ExerciseCategory::Quads, ExerciseCategory::Glutes],
                'track_options' => [ExerciseTrackOption::Reps],
            ],
            [
                'name' => 'Plank',
                'description' => 'Static core hold.',
                'exercise_type' => ExerciseType::Bodyweight,
                'categories' => [ExerciseCategory::Abs],
                'track_options' => [ExerciseTrackOption::Time],
            ],
            [
                'name' => 'Treadmill Run',
                'description' => 'Steady-state running on a treadmill.',
                'exercise_type' => ExerciseType::Bodyweight,
                'categories' => [ExerciseCategory::Cardio],
                'track_options' => [ExerciseTrackOption::Time, ExerciseTrackOption::Distance],
            ],
        ];

        foreach ($exercises as $attributes) {
            Exercise::query()->firstOrCreate(
                ['name' => $attributes['name']],
                [
                    'description' => $attributes['description'],
                    'exercise_type' => $attributes['exercise_type'],
                    'categories' => array_map(
                        fn (ExerciseCategory $category): string => $category->value,
                        $attributes['categories'],
                    ),
                    'track_options' => array_map(
                        fn (ExerciseTrackOption $option): string => $option->value,
                        $attributes['track_options'],
                    ),
                ],
            );
        }
    }
}
