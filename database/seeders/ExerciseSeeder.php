<?php

namespace Database\Seeders;

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Enums\Muscle;
use App\Models\Equipment;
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
                'exercise_type' => ExerciseType::Weighted,
                'category' => ExerciseCategory::Strength,
                'track_options' => [ExerciseTrackOption::Reps],
                'primary_muscle' => Muscle::Chest,
                'secondary_muscles' => [Muscle::Triceps, Muscle::Shoulders],
                'equipment' => ['Barbell', 'Bench'],
            ],
            [
                'name' => 'Pull-Up',
                'description' => 'Bodyweight vertical pulling movement.',
                'exercise_type' => ExerciseType::Bodyweight,
                'category' => ExerciseCategory::Strength,
                'track_options' => [ExerciseTrackOption::Reps],
                'primary_muscle' => Muscle::Back,
                'secondary_muscles' => [Muscle::Biceps],
                'equipment' => ['Pull-Up Bar'],
            ],
            [
                'name' => 'Squat',
                'description' => 'Barbell back squat.',
                'exercise_type' => ExerciseType::Weighted,
                'category' => ExerciseCategory::Strength,
                'track_options' => [ExerciseTrackOption::Reps],
                'primary_muscle' => Muscle::Quads,
                'secondary_muscles' => [Muscle::Glutes, Muscle::Hamstrings, Muscle::LowerBack],
                'equipment' => ['Barbell', 'Squat Rack'],
            ],
            [
                'name' => 'Plank',
                'description' => 'Static core hold.',
                'exercise_type' => ExerciseType::Bodyweight,
                'category' => ExerciseCategory::Strength,
                'track_options' => [ExerciseTrackOption::Time],
                'primary_muscle' => Muscle::Abs,
                'secondary_muscles' => [Muscle::Obliques, Muscle::LowerBack],
                'equipment' => [],
            ],
            [
                'name' => 'Treadmill Run',
                'description' => 'Steady-state running on a treadmill.',
                'exercise_type' => ExerciseType::Bodyweight,
                'category' => ExerciseCategory::Cardio,
                'track_options' => [ExerciseTrackOption::Time, ExerciseTrackOption::Distance],
                'primary_muscle' => Muscle::Quads,
                'secondary_muscles' => [Muscle::Hamstrings, Muscle::Calves, Muscle::Glutes],
                'equipment' => ['Machine'],
            ],
            [
                'name' => 'Dumbbell Curl',
                'description' => 'Standing biceps curl with dumbbells.',
                'exercise_type' => ExerciseType::Weighted,
                'category' => ExerciseCategory::Strength,
                'track_options' => [ExerciseTrackOption::Reps],
                'primary_muscle' => Muscle::Biceps,
                'secondary_muscles' => [Muscle::Forearms],
                'equipment' => ['Dumbbells'],
            ],
            [
                'name' => 'Hamstring Stretch',
                'description' => 'Seated forward-fold hamstring stretch.',
                'exercise_type' => ExerciseType::Bodyweight,
                'category' => ExerciseCategory::Stretching,
                'track_options' => [ExerciseTrackOption::Time],
                'primary_muscle' => Muscle::Hamstrings,
                'secondary_muscles' => [],
                'equipment' => ['Exercise Bands'],
            ],
        ];

        foreach ($exercises as $attributes) {
            $exercise = Exercise::query()->updateOrCreate(
                ['name' => $attributes['name']],
                [
                    'description' => $attributes['description'],
                    'exercise_type' => $attributes['exercise_type'],
                    'category' => $attributes['category'],
                    'track_options' => array_map(
                        fn (ExerciseTrackOption $option): string => $option->value,
                        $attributes['track_options'],
                    ),
                    'primary_muscle' => $attributes['primary_muscle']->value,
                    'secondary_muscles' => array_map(
                        fn (Muscle $muscle): string => $muscle->value,
                        $attributes['secondary_muscles'],
                    ),
                ],
            );

            $equipmentIds = Equipment::query()
                ->whereIn('name', $attributes['equipment'])
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $exercise->syncEquipment(array_values($equipmentIds));
        }
    }
}
