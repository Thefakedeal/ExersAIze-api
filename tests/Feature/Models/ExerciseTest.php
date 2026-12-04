<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\User;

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

test('exercise factory produces valid system exercises by default', function () {
    $exercise = Exercise::factory()->create();

    expect($exercise->name)->not->toBeEmpty()
        ->and($exercise->isSystem())->toBeTrue()
        ->and($exercise->isCustom())->toBeFalse()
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

test('custom exercises identify their owner and classification', function () {
    $owner = User::factory()->create();
    $exercise = Exercise::factory()->custom($owner)->create();

    expect($exercise->isCustom())->toBeTrue()
        ->and($exercise->isSystem())->toBeFalse()
        ->and($exercise->user?->is($owner))->toBeTrue()
        ->and($owner->exercises()->sole()->is($exercise))->toBeTrue();
});

test('system and ownership scopes separate exercise collections', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $systemExercise = Exercise::factory()->create();
    $ownedExercise = Exercise::factory()->custom($owner)->create();
    Exercise::factory()->custom($otherUser)->create();

    expect(Exercise::query()->system()->sole()->is($systemExercise))->toBeTrue()
        ->and(Exercise::query()->ownedBy($owner)->sole()->is($ownedExercise))->toBeTrue();
});

test('new exercises receive unique uuids while retaining integer primary keys', function () {
    $firstExercise = Exercise::factory()->create();
    $secondExercise = Exercise::factory()->create();

    expect($firstExercise->uuid)->toBeUuid()
        ->and($secondExercise->uuid)->toBeUuid()
        ->and($firstExercise->uuid)->not->toBe($secondExercise->uuid)
        ->and($firstExercise->getRouteKeyName())->toBe('uuid')
        ->and($firstExercise->getKeyType())->toBe('int')
        ->and($firstExercise->getIncrementing())->toBeTrue()
        ->and($firstExercise->id)->toBeInt();
});

test('deleting a user cascades to their custom exercises only', function () {
    $owner = User::factory()->create();
    $customExercise = Exercise::factory()->custom($owner)->create();
    $systemExercise = Exercise::factory()->create();

    $owner->delete();

    $this->assertModelMissing($customExercise);
    $this->assertModelExists($systemExercise);
});
