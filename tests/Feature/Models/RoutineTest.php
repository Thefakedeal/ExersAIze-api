<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;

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

test('system and custom routines are identified by their owner', function () {
    $system = Routine::factory()->create();
    $custom = Routine::factory()->custom(User::factory()->create())->create();

    expect($system->isSystem())->toBeTrue()
        ->and($system->isCustom())->toBeFalse()
        ->and($custom->isSystem())->toBeFalse()
        ->and($custom->isCustom())->toBeTrue();
});

test('the system scope returns only system routines', function () {
    $system = Routine::factory()->create();
    Routine::factory()->custom(User::factory()->create())->create();

    expect(Routine::query()->system()->sole()->is($system))->toBeTrue();
});

test('the owned by scope returns only the given users custom routines', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $owned = Routine::factory()->custom($user)->create();
    Routine::factory()->custom($otherUser)->create();
    Routine::factory()->create();

    expect(Routine::query()->ownedBy($user)->sole()->is($owned))->toBeTrue();
});

test('every routine receives a unique uuid used for route binding', function () {
    $first = Routine::factory()->create();
    $second = Routine::factory()->create();

    expect($first->uuid)->toBeUuid()
        ->and($second->uuid)->toBeUuid()
        ->and($first->uuid)->not->toBe($second->uuid)
        ->and($first->getRouteKeyName())->toBe('uuid');
});

test('a custom routine belongs to its owner and is returned by the user relation', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create();

    expect($routine->user->is($user))->toBeTrue()
        ->and($user->routines()->sole()->is($routine))->toBeTrue();
});

test('deleting a user cascades to their custom routines only', function () {
    $user = User::factory()->create();
    $custom = Routine::factory()->custom($user)->create();
    $system = Routine::factory()->create();

    $user->delete();

    $this->assertModelMissing($custom);
    $this->assertModelExists($system);
});
