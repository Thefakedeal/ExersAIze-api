<?php

use App\Models\Exercise;
use App\Models\Routine;

test('routine factory produces valid values', function () {
    $routine = Routine::factory()->create();

    expect($routine->name)->not->toBeEmpty()
        ->and($routine->description === null || is_string($routine->description))->toBeTrue();
});

test('a routine belongs to many exercises', function () {
    $routine = Routine::factory()->create();
    $exercises = Exercise::factory()->count(2)->create();

    $routine->syncExercises($exercises->modelKeys());

    expect($routine->exercises()->count())->toBe(2)
        ->and($routine->exercises->pluck('id')->all())->toEqualCanonicalizing($exercises->modelKeys());
});

test('an exercise belongs to many routines', function () {
    $exercise = Exercise::factory()->create();
    $routines = Routine::factory()->count(2)->create();

    foreach ($routines as $routine) {
        $routine->syncExercises([$exercise->id]);
    }

    expect($exercise->routines()->count())->toBe(2)
        ->and($exercise->routines->pluck('id')->all())->toEqualCanonicalizing($routines->modelKeys());
});

test('routine exercises are stored and returned in their saved order', function () {
    $routine = Routine::factory()->create();
    $exercises = Exercise::factory()->count(3)->create();
    $orderedIds = [$exercises[2]->id, $exercises[0]->id, $exercises[1]->id];

    $routine->syncExercises($orderedIds);

    $routine->refresh();

    expect($routine->exercises()->pluck('exercises.id')->all())->toBe($orderedIds)
        ->and($routine->exercises->pluck('id')->all())->toBe($orderedIds);

    $this->assertDatabaseHas('exercise_routine', [
        'routine_id' => $routine->id,
        'exercise_id' => $orderedIds[0],
        'position' => 0,
    ]);
    $this->assertDatabaseHas('exercise_routine', [
        'routine_id' => $routine->id,
        'exercise_id' => $orderedIds[2],
        'position' => 2,
    ]);
});

test('syncing exercises again replaces their saved order', function () {
    $routine = Routine::factory()->create();
    $exercises = Exercise::factory()->count(3)->create();

    $routine->syncExercises([$exercises[0]->id, $exercises[1]->id, $exercises[2]->id]);
    $routine->syncExercises([$exercises[2]->id, $exercises[0]->id, $exercises[1]->id]);

    expect($routine->exercises()->pluck('exercises.id')->all())->toBe([
        $exercises[2]->id,
        $exercises[0]->id,
        $exercises[1]->id,
    ]);
});

test('syncing exercise ids stops duplicate pivot rows', function () {
    $routine = Routine::factory()->create();
    $exercise = Exercise::factory()->create();

    $routine->exercises()->sync([$exercise->id, $exercise->id]);

    $this->assertDatabaseCount('exercise_routine', 1);
});
