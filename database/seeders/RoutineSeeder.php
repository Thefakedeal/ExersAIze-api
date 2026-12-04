<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\Routine;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoutineSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed sample routines and link representative exercises.
     */
    public function run(): void
    {
        $exercises = Exercise::query()->pluck('id', 'name');

        $routines = [
            [
                'name' => 'Beginner Full Body',
                'description' => 'A simple full-body routine for new lifters.',
                'exercises' => ['Squat', 'Bench Press', 'Plank'],
            ],
            [
                'name' => 'Upper Body Strength',
                'description' => 'Strength work for the chest and back.',
                'exercises' => ['Bench Press', 'Pull-Up'],
            ],
            [
                'name' => 'Conditioning Circuit',
                'description' => 'A short circuit that combines strength and cardio.',
                'exercises' => ['Treadmill Run', 'Plank'],
            ],
        ];

        foreach ($routines as $attributes) {
            $routine = Routine::query()->firstOrCreate(
                ['name' => $attributes['name']],
                ['description' => $attributes['description']],
            );

            $exerciseIds = collect($attributes['exercises'])
                ->map(fn (string $name): int => (int) $exercises->get($name))
                ->values()
                ->all();

            $routine->syncExercises($exerciseIds);
        }
    }
}
