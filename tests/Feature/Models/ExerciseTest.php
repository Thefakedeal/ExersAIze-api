<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;

test('exercise model casts attributes correctly', function () {
    $exercise = Exercise::factory()->create([
        'exercise_type' => ExerciseType::Strength->value,
        'categories' => [ExerciseCategory::Chest->value, ExerciseCategory::Triceps->value],
        'track_options' => [ExerciseTrackOption::Reps->value],
    ]);

    expect($exercise->exercise_type)->toBe(ExerciseType::Strength)
        ->and($exercise->categories)->toBe([ExerciseCategory::Chest->value, ExerciseCategory::Triceps->value])
        ->and($exercise->track_options)->toBe([ExerciseTrackOption::Reps->value]);
});

test('exercise factory produces valid values', function () {
    $exercise = Exercise::factory()->create();

    expect($exercise->name)->not->toBeEmpty()
        ->and(ExerciseType::tryFrom($exercise->exercise_type->value))->not->toBeNull()
        ->and($exercise->categories)->toBeArray()->not->toBeEmpty()
        ->and($exercise->track_options)->toBeArray()->not->toBeEmpty();

    foreach ($exercise->categories as $category) {
        expect(ExerciseCategory::tryFrom($category))->not->toBeNull();
    }

    foreach ($exercise->track_options as $option) {
        expect(ExerciseTrackOption::tryFrom($option))->not->toBeNull();
    }
});
