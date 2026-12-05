<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;

test('custom routine endpoints return 401 without authentication', function () {
    $this->getJson('/api/custom-routines')->assertUnauthorized();

    $this->postJson('/api/custom-routines', validCustomRoutineAttributes())
        ->assertUnauthorized();

    $this->assertDatabaseCount('routines', 0);
});

test('a user can create a custom routine with system exercises and a supplied user id is ignored', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercises = Exercise::factory()->count(2)->create();

    $response = $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes([
            'name' => 'Morning Strength',
            'exercises' => [$exercises[1]->id, $exercises[0]->id],
            'user_id' => $otherUser->id,
        ]));

    $routine = $user->routines()->sole();

    $response->assertCreated()
        ->assertJsonPath('data.uuid', $routine->uuid)
        ->assertJsonPath('data.name', 'Morning Strength')
        ->assertJsonPath('data.is_custom', true)
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid)
        ->assertJsonMissingPath('data.user_id');

    expect($routine->user_id)->toBe($user->id)
        ->and($routine->uuid)->toBeUuid()
        ->and($routine->exercises()->pluck('exercises.id')->all())
        ->toBe([$exercises[1]->id, $exercises[0]->id]);

    $this->assertDatabaseHas('routines', [
        'id' => $routine->id,
        'name' => 'Morning Strength',
        'user_id' => $user->id,
    ]);
});

test('a user can create a custom routine with their own custom exercise', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes([
            'exercises' => [$exercise->id],
        ]))
        ->assertCreated()
        ->assertJsonPath('data.exercises.0.uuid', $exercise->uuid)
        ->assertJsonPath('data.exercises.0.is_custom', true);

    $routine = $user->routines()->sole();

    expect($routine->exercises()->sole()->is($exercise))->toBeTrue();
});

test('custom routine creation returns 422 for a missing name', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name'])
        ->assertJsonPath('errors.name.0', 'The name field is required.');

    $this->assertDatabaseCount('routines', 0);
});

test('custom routine creation returns 422 for duplicate exercise ids', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes([
            'exercises' => [$exercise->id, $exercise->id],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['exercises'])
        ->assertJsonPath('errors.exercises.0', 'The exercises field must not contain duplicate values.');

    $this->assertDatabaseCount('routines', 0);
});

test('different users can create custom routines with the same name', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    $this->withToken($firstUser->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes(['name' => 'Shared Name']))
        ->assertCreated();

    $this->app['auth']->forgetGuards();

    $this->withToken($secondUser->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes(['name' => 'Shared Name']))
        ->assertCreated();

    $this->assertDatabaseHas('routines', ['name' => 'Shared Name', 'user_id' => $firstUser->id]);
    $this->assertDatabaseHas('routines', ['name' => 'Shared Name', 'user_id' => $secondUser->id]);
});

test('one user receives 422 when reusing a custom routine name', function () {
    $user = User::factory()->create();
    Routine::factory()->custom($user)->create(['name' => 'Duplicate Name']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes(['name' => 'Duplicate Name']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name'])
        ->assertJsonPath('errors.name.0', 'The name has already been taken.');

    expect($user->routines()->count())->toBe(1);
});

test('a user receives 422 when adding another users custom exercise', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-routines', validCustomRoutineAttributes([
            'exercises' => [$exercise->id],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['exercises.0'])
        ->assertJsonFragment(['exercises.0' => ['The selected exercises.0 is invalid.']]);

    $this->assertDatabaseCount('routines', 0);
    $this->assertDatabaseCount('exercise_routine', 0);
});

test('the custom routine index returns only the users routines ordered by name', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    Routine::factory()->custom($user)->create(['name' => 'Zebra Routine']);
    Routine::factory()->custom($user)->create(['name' => 'Alpha Routine']);
    Routine::factory()->custom($otherUser)->create(['name' => 'Other User Routine']);
    Routine::factory()->create(['name' => 'System Routine']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/custom-routines')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Alpha Routine')
        ->assertJsonPath('data.1.name', 'Zebra Routine')
        ->assertJsonStructure(['links', 'meta'])
        ->assertJsonMissingPath('data.0.user_id')
        ->assertJsonMissingPath('data.0.exercises');
});

test('a user can retrieve their custom routine with ordered exercises by uuid', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create();
    $exercises = Exercise::factory()->count(2)->create();
    $routine->syncExercises([$exercises[1]->id, $exercises[0]->id]);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/custom-routines/{$routine->uuid}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $routine->uuid)
        ->assertJsonPath('data.name', $routine->name)
        ->assertJsonPath('data.is_custom', true)
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid)
        ->assertJsonMissingPath('data.user_id');
});

test('retrieving another users custom routine returns 404', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/custom-routines/{$routine->uuid}")
        ->assertNotFound();
});

test('retrieving a system routine from the custom endpoint returns 404', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/custom-routines/{$routine->uuid}")
        ->assertNotFound();
});

test('a user can update their custom routine and exercise order without changing its owner', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercises = Exercise::factory()->count(2)->create();
    $routine = Routine::factory()->custom($user)->create(['name' => 'Original Name']);
    $routine->syncExercises([$exercises[0]->id]);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->putJson("/api/custom-routines/{$routine->uuid}", validCustomRoutineAttributes([
            'name' => 'Original Name',
            'description' => 'Updated description.',
            'exercises' => [$exercises[1]->id, $exercises[0]->id],
            'user_id' => $otherUser->id,
        ]))
        ->assertOk()
        ->assertJsonPath('data.name', 'Original Name')
        ->assertJsonPath('data.description', 'Updated description.')
        ->assertJsonPath('data.is_custom', true)
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid);

    $this->assertDatabaseHas('routines', [
        'id' => $routine->id,
        'description' => 'Updated description.',
        'user_id' => $user->id,
    ]);

    expect($routine->refresh()->exercises()->pluck('exercises.id')->all())
        ->toBe([$exercises[1]->id, $exercises[0]->id]);
});

test('updating another users custom routine returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create(['name' => 'Original Name']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->putJson("/api/custom-routines/{$routine->uuid}", validCustomRoutineAttributes(['name' => 'Changed Name']))
        ->assertNotFound();

    $this->assertDatabaseHas('routines', ['id' => $routine->id, 'name' => 'Original Name']);
});

test('invalid input cannot reveal another users custom routine through update validation', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->putJson("/api/custom-routines/{$routine->uuid}", [])
        ->assertNotFound();
});

test('a user can delete their custom routine and its exercise links', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create();
    $exercise = Exercise::factory()->create();
    $routine->syncExercises([$exercise->id]);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->deleteJson("/api/custom-routines/{$routine->uuid}")
        ->assertNoContent();

    $this->assertModelMissing($routine);
    $this->assertDatabaseCount('exercise_routine', 0);
});

test('deleting another users custom routine returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->deleteJson("/api/custom-routines/{$routine->uuid}")
        ->assertNotFound();

    $this->assertModelExists($routine);
});

test('the public routine index returns system routines only', function () {
    $user = User::factory()->create();
    Routine::factory()->create(['name' => 'System Routine']);
    Routine::factory()->custom($user)->create(['name' => 'Custom Routine']);

    $this->getJson('/api/routines')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'System Routine')
        ->assertJsonPath('data.0.is_custom', false)
        ->assertJsonMissing(['name' => 'Custom Routine']);
});

test('the public routine detail returns a system routine by uuid', function () {
    $routine = Routine::factory()->create();

    $this->getJson("/api/routines/{$routine->uuid}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $routine->uuid)
        ->assertJsonPath('data.is_custom', false);
});

test('the public routine detail returns 404 for a custom routine', function () {
    $routine = Routine::factory()->custom(User::factory()->create())->create();

    $this->getJson("/api/routines/{$routine->uuid}")
        ->assertNotFound();
});

/**
 * Return valid custom routine request attributes.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validCustomRoutineAttributes(array $overrides = []): array
{
    return array_merge([
        'name' => 'Custom Routine',
        'description' => 'A user-created routine.',
        'exercises' => [],
    ], $overrides);
}
