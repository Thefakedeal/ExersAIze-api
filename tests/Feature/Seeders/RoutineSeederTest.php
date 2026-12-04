<?php

use App\Models\Routine;
use Database\Seeders\ExerciseSeeder;
use Database\Seeders\RoutineSeeder;

test('the routine seeder stores exercises in the declared order', function () {
    $this->seed(ExerciseSeeder::class);
    $this->seed(RoutineSeeder::class);

    $routine = Routine::query()->where('name', 'Beginner Full Body')->firstOrFail();

    expect($routine->exercises->pluck('name')->all())->toBe([
        'Squat',
        'Bench Press',
        'Plank',
    ]);
});
