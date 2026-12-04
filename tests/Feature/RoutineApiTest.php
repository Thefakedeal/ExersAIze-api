<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;

test('authenticated users with permission can list routines with pagination', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'Full Body']);
    Routine::factory()->create(['name' => 'Upper Body']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/routines')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'description', 'created_at', 'updated_at'],
            ],
            'links',
            'meta',
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonMissingPath('data.0.exercises');
});

test('the routine index orders routines by name', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'Zeta Routine']);
    Routine::factory()->create(['name' => 'Alpha Routine']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/routines')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Alpha Routine')
        ->assertJsonPath('data.1.name', 'Zeta Routine');
});

test('authenticated users with permission can retrieve a routine with its exercises in order', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();
    $exercises = Exercise::factory()->count(2)->create();
    $routine->syncExercises([$exercises[1]->id, $exercises[0]->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/routines/{$routine->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $routine->id)
        ->assertJsonPath('data.name', $routine->name)
        ->assertJsonCount(2, 'data.exercises')
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid);
});

test('authorized users can create a routine with exercises in the requested order', function () {
    $admin = adminUser();
    $exercises = Exercise::factory()->count(2)->create();
    $orderedIds = [$exercises[1]->id, $exercises[0]->id];
    $token = $admin->createToken('test')->plainTextToken;

    $response = $this->withToken($token)
        ->postJson('/api/routines', [
            'name' => 'Full Body',
            'description' => 'A balanced routine.',
            'exercises' => $orderedIds,
        ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Full Body')
        ->assertJsonCount(2, 'data.exercises')
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid);

    $routine = Routine::query()->where('name', 'Full Body')->firstOrFail();

    expect($routine->exercises()->pluck('exercises.id')->all())->toBe($orderedIds);
    $this->assertDatabaseCount('exercise_routine', 2);

    $this->withToken($token)
        ->getJson("/api/routines/{$routine->id}")
        ->assertOk()
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid);
});

test('authorized users can update a routine and replace its exercises in the requested order', function () {
    $admin = adminUser();
    $first = Exercise::factory()->create();
    $second = Exercise::factory()->create();
    $third = Exercise::factory()->create();
    $routine = Routine::factory()->create(['name' => 'Old Routine']);
    $routine->syncExercises([$first->id, $second->id, $third->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/routines/{$routine->id}", [
            'name' => 'New Routine',
            'description' => 'Updated description.',
            'exercises' => [$third->id, $first->id],
        ])
        ->assertOk()
        ->assertJsonPath('data.id', $routine->id)
        ->assertJsonPath('data.name', 'New Routine')
        ->assertJsonCount(2, 'data.exercises')
        ->assertJsonPath('data.exercises.0.uuid', $third->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $first->uuid);

    $this->assertDatabaseHas('routines', ['id' => $routine->id, 'name' => 'New Routine']);
    $this->assertDatabaseHas('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $third->id, 'position' => 0]);
    $this->assertDatabaseHas('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $first->id, 'position' => 1]);
    $this->assertDatabaseMissing('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $second->id]);

    expect($routine->refresh()->exercises()->pluck('exercises.id')->all())->toBe([$third->id, $first->id]);
});

test('authorized users can delete a routine', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();
    $exercise = Exercise::factory()->create();
    $routine->syncExercises([$exercise->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/routines/{$routine->id}")
        ->assertNoContent();

    $this->assertModelMissing($routine);
    $this->assertDatabaseCount('exercise_routine', 0);
});

test('routine creation validates its input', function () {
    $admin = adminUser();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/routines', [
            'name' => '',
            'exercises' => [999999],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'exercises.0']);
});

test('routine creation rejects a non-array exercise list', function () {
    $admin = adminUser();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/routines', [
            'name' => 'Bad Exercises',
            'exercises' => 'not-an-array',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['exercises']);
});

test('routine creation rejects duplicate exercise ids', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/routines', [
            'name' => 'Duplicate Exercises',
            'exercises' => [$exercise->id, $exercise->id],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['exercises']);
});

test('routine names must be unique', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'Full Body']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/routines', ['name' => 'Full Body'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);
});

test('a routine may be updated without changing its name', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create(['name' => 'Full Body']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/routines/{$routine->id}", [
            'name' => 'Full Body',
            'description' => 'A new description.',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Full Body');
});

test('routine endpoints require authentication', function () {
    $this->getJson('/api/routines')->assertUnauthorized();
});

test('routine endpoints require permission', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/routines')
        ->assertForbidden();
});

test('missing routines return a 404', function () {
    $admin = adminUser();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/routines/999999')
        ->assertNotFound();
});
