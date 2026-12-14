<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Enums\Muscle;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;

test('custom exercise endpoints return 401 without authentication', function () {
    $this->getJson('/api/custom-exercises')->assertUnauthorized();

    $this->postJson('/api/custom-exercises', validCustomExerciseAttributes())
        ->assertUnauthorized();

    $this->assertDatabaseCount('exercises', 0);
});

test('a user can create a custom exercise and a supplied user id is ignored', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $response = $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes([
            'name' => 'My Bench Press',
            'user_id' => $otherUser->id,
        ]));

    $exercise = $user->exercises()->sole();

    $response->assertCreated()
        ->assertJsonPath('data.uuid', $exercise->uuid)
        ->assertJsonPath('data.name', 'My Bench Press')
        ->assertJsonPath('data.is_custom', true)
        ->assertJsonPath('data.primary_muscle', Muscle::Chest->value)
        ->assertJsonPath('data.secondary_muscles', [Muscle::Triceps->value])
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.user_id');

    expect($exercise->user_id)->toBe($user->id)
        ->and($exercise->uuid)->toBeUuid()
        ->and($exercise->primary_muscle)->toBe(Muscle::Chest)
        ->and($exercise->secondary_muscles)->toBe([Muscle::Triceps->value]);

    $this->assertDatabaseHas('exercises', [
        'id' => $exercise->id,
        'name' => 'My Bench Press',
        'user_id' => $user->id,
        'primary_muscle' => Muscle::Chest->value,
    ]);
});

test('custom exercise creation returns 422 for missing required fields', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'exercise_type', 'category', 'track_options', 'primary_muscle'])
        ->assertJsonPath('errors.name.0', 'The name field is required.');

    $this->assertDatabaseCount('exercises', 0);
});

test('custom exercise creation returns 422 for invalid vocabulary values', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes([
            'exercise_type' => 'invalid',
            'category' => 'invalid',
            'track_options' => ['invalid'],
            'primary_muscle' => 'invalid',
            'secondary_muscles' => ['invalid'],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['exercise_type', 'category', 'track_options.0', 'primary_muscle', 'secondary_muscles.0']);

    $this->assertDatabaseCount('exercises', 0);
});

test('custom exercise creation returns 422 for duplicate array values', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes([
            'track_options' => [ExerciseTrackOption::Reps->value, ExerciseTrackOption::Reps->value],
            'secondary_muscles' => [Muscle::Triceps->value, Muscle::Triceps->value],
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['track_options', 'secondary_muscles'])
        ->assertJsonPath('errors.track_options.0', 'The track_options field must not contain duplicate values.');

    $this->assertDatabaseCount('exercises', 0);
});

test('different users can create custom exercises with the same name', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    $this->withToken($firstUser->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes(['name' => 'Shared Name']))
        ->assertCreated();

    $this->app['auth']->forgetGuards();

    $this->withToken($secondUser->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes(['name' => 'Shared Name']))
        ->assertCreated();

    $this->assertDatabaseHas('exercises', ['name' => 'Shared Name', 'user_id' => $firstUser->id]);
    $this->assertDatabaseHas('exercises', ['name' => 'Shared Name', 'user_id' => $secondUser->id]);
});

test('one user receives 422 when reusing a custom exercise name', function () {
    $user = User::factory()->create();
    Exercise::factory()->custom($user)->create(['name' => 'Duplicate Name']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes(['name' => 'Duplicate Name']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name'])
        ->assertJsonPath('errors.name.0', 'The name has already been taken.');

    expect($user->exercises()->count())->toBe(1);
});

test('the custom exercise index returns only the users exercises ordered by name', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    Exercise::factory()->custom($user)->create(['name' => 'Zebra Exercise']);
    Exercise::factory()->custom($user)->create(['name' => 'Alpha Exercise']);
    Exercise::factory()->custom($otherUser)->create(['name' => 'Other User Exercise']);
    Exercise::factory()->create(['name' => 'System Exercise']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/custom-exercises')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Alpha Exercise')
        ->assertJsonPath('data.1.name', 'Zebra Exercise')
        ->assertJsonStructure(['links', 'meta'])
        ->assertJsonMissingPath('data.0.id')
        ->assertJsonMissingPath('data.0.user_id');
});

test('a user can retrieve their custom exercise by uuid', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/custom-exercises/{$exercise->uuid}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $exercise->uuid)
        ->assertJsonPath('data.name', $exercise->name)
        ->assertJsonPath('data.is_custom', true)
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.user_id');
});

test('retrieving another users custom exercise returns 404', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/custom-exercises/{$exercise->uuid}")
        ->assertNotFound();
});

test('retrieving a system exercise from the custom endpoint returns 404', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/custom-exercises/{$exercise->uuid}")
        ->assertNotFound();
});

test('a user can update their custom exercise without changing its owner', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create(['name' => 'Original Name']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->putJson("/api/custom-exercises/{$exercise->uuid}", validCustomExerciseAttributes([
            'name' => 'Original Name',
            'description' => 'Updated description.',
            'user_id' => $otherUser->id,
        ]))
        ->assertOk()
        ->assertJsonPath('data.name', 'Original Name')
        ->assertJsonPath('data.description', 'Updated description.')
        ->assertJsonPath('data.is_custom', true);

    $this->assertDatabaseHas('exercises', [
        'id' => $exercise->id,
        'description' => 'Updated description.',
        'user_id' => $user->id,
    ]);
});

test('updating another users custom exercise returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create(['name' => 'Original Name']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->putJson("/api/custom-exercises/{$exercise->uuid}", validCustomExerciseAttributes(['name' => 'Changed Name']))
        ->assertNotFound();

    $this->assertDatabaseHas('exercises', ['id' => $exercise->id, 'name' => 'Original Name']);
});

test('invalid input cannot reveal another users custom exercise through update validation', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->putJson("/api/custom-exercises/{$exercise->uuid}", [])
        ->assertNotFound();
});

test('a user can delete their custom exercise', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->deleteJson("/api/custom-exercises/{$exercise->uuid}")
        ->assertNoContent();

    $this->assertModelMissing($exercise);
});

test('deleting another users custom exercise returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->deleteJson("/api/custom-exercises/{$exercise->uuid}")
        ->assertNotFound();

    $this->assertModelExists($exercise);
});

test('a user can attach equipment to their custom exercise', function () {
    $user = User::factory()->create();
    $barbell = Equipment::factory()->create(['name' => 'Barbell']);
    $bench = Equipment::factory()->create(['name' => 'Bench']);

    $response = $this->withToken($user->createToken('test')->plainTextToken)
        ->postJson('/api/custom-exercises', validCustomExerciseAttributes([
            'name' => 'Weighted Press',
            'equipment' => [$barbell->id, $bench->id],
        ]));

    $exercise = $user->exercises()->sole();

    $response->assertCreated()
        ->assertJsonCount(2, 'data.equipment');

    expect($exercise->equipment->pluck('id')->sort()->values()->all())
        ->toBe(collect([$barbell->id, $bench->id])->sort()->values()->all());
});

/**
 * Return valid custom exercise request attributes.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validCustomExerciseAttributes(array $overrides = []): array
{
    return array_merge([
        'name' => 'Custom Exercise',
        'description' => 'A user-created exercise.',
        'exercise_type' => ExerciseType::Weighted->value,
        'category' => ExerciseCategory::Strength->value,
        'track_options' => [ExerciseTrackOption::Reps->value],
        'primary_muscle' => Muscle::Chest->value,
        'secondary_muscles' => [Muscle::Triceps->value],
    ], $overrides);
}
