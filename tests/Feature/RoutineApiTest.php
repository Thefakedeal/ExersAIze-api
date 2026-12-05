<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;

test('staff users can list routines with pagination', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'Full Body']);
    Routine::factory()->create(['name' => 'Upper Body']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/routines')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'uuid', 'is_custom', 'name', 'description', 'created_at', 'updated_at'],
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

test('staff users can retrieve a routine with its exercises in order', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();
    $exercises = Exercise::factory()->count(2)->create();
    $routine->syncExercises([$exercises[1]->id, $exercises[0]->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/routines/{$routine->uuid}")
        ->assertOk()
        ->assertJsonPath('data.id', $routine->id)
        ->assertJsonPath('data.name', $routine->name)
        ->assertJsonCount(2, 'data.exercises')
        ->assertJsonPath('data.exercises.0.uuid', $exercises[1]->uuid)
        ->assertJsonPath('data.exercises.1.uuid', $exercises[0]->uuid);
});

test('system routine creation returns 405 and does not persist data', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/routines', [
            'name' => 'Full Body',
            'description' => 'A balanced routine.',
            'exercises' => [$exercise->id],
        ])
        ->assertMethodNotAllowed();

    $this->assertDatabaseCount('routines', 0);
    $this->assertDatabaseCount('exercise_routine', 0);
});

test('system routine updates return 405 and preserve the routine and exercise order', function () {
    $admin = adminUser();
    $first = Exercise::factory()->create();
    $second = Exercise::factory()->create();
    $third = Exercise::factory()->create();
    $routine = Routine::factory()->create(['name' => 'Old Routine']);
    $routine->syncExercises([$first->id, $second->id, $third->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/routines/{$routine->uuid}", [
            'name' => 'New Routine',
            'description' => 'Updated description.',
            'exercises' => [$third->id, $first->id],
        ])
        ->assertMethodNotAllowed();

    $this->assertDatabaseHas('routines', ['id' => $routine->id, 'name' => 'Old Routine']);
    $this->assertDatabaseCount('exercise_routine', 3);

    expect($routine->refresh()->exercises()->pluck('exercises.id')->all())
        ->toBe([$first->id, $second->id, $third->id]);
});

test('system routine deletion returns 405 and preserves the routine', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();
    $exercise = Exercise::factory()->create();
    $routine->syncExercises([$exercise->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/routines/{$routine->uuid}")
        ->assertMethodNotAllowed();

    $this->assertModelExists($routine);
    $this->assertDatabaseCount('exercise_routine', 1);
});

test('authenticated users without routine permissions can list routines', function () {
    $user = User::factory()->create();
    Routine::factory()->count(2)->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/routines')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('authenticated users without routine permissions can retrieve a routine', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->create(['name' => 'Public Routine']);
    $exercise = Exercise::factory()->create();
    $routine->syncExercises([$exercise->id]);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/routines/{$routine->uuid}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Public Routine')
        ->assertJsonCount(1, 'data.exercises');
});

test('unauthenticated users can list routines', function () {
    Routine::factory()->count(2)->create();

    $this->getJson('/api/routines')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('unauthenticated users can retrieve a routine with its exercises', function () {
    $routine = Routine::factory()->create(['name' => 'Public Routine']);
    $exercise = Exercise::factory()->create();
    $routine->syncExercises([$exercise->id]);

    $this->getJson("/api/routines/{$routine->uuid}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Public Routine')
        ->assertJsonPath('data.exercises.0.uuid', $exercise->uuid)
        ->assertJsonPath('data.exercises.0.is_custom', false)
        ->assertJsonMissingPath('data.exercises.0.id')
        ->assertJsonMissingPath('data.exercises.0.user_id');
});

test('routine details return an empty exercise list when none are linked', function () {
    $routine = Routine::factory()->create();

    $this->getJson("/api/routines/{$routine->uuid}")
        ->assertOk()
        ->assertJsonPath('data.exercises', []);
});

test('the public routine index returns the requested page', function () {
    Routine::factory()->count(16)->create();

    $this->getJson('/api/routines?page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.total', 16);
});

test('unauthenticated users receive 404 for missing routine details', function () {
    $this->getJson('/api/routines/999999')
        ->assertNotFound();
});

test('authenticated staff receive 404 for missing routine details', function () {
    $admin = adminUser();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/routines/999999')
        ->assertNotFound();
});
