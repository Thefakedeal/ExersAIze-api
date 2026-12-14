<?php

use App\Models\Exercise;
use App\Models\User;

test('unauthenticated users can list system exercises only', function () {
    Exercise::factory()->count(3)->create();
    Exercise::factory()->custom(User::factory()->create())->count(2)->create();

    $response = $this->getJson('/api/exercises');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['uuid', 'is_custom', 'name', 'description', 'exercise_type', 'category', 'track_options', 'primary_muscle', 'secondary_muscles', 'equipment', 'created_at', 'updated_at'],
            ],
        ])
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.is_custom', false)
        ->assertJsonMissingPath('data.0.id')
        ->assertJsonMissingPath('data.0.user_id')
        ->assertJsonMissingPath('links')
        ->assertJsonMissingPath('meta');
});

test('unauthenticated users can retrieve a system exercise by uuid', function () {
    $exercise = Exercise::factory()->create();

    $response = $this->getJson("/api/exercises/{$exercise->uuid}");

    $response->assertOk()
        ->assertJsonPath('data.uuid', $exercise->uuid)
        ->assertJsonPath('data.is_custom', false)
        ->assertJsonPath('data.name', $exercise->name)
        ->assertJsonPath('data.exercise_type', $exercise->exercise_type->value)
        ->assertJsonPath('data.category', $exercise->category->value)
        ->assertJsonPath('data.track_options', $exercise->track_options)
        ->assertJsonPath('data.primary_muscle', $exercise->primary_muscle?->value)
        ->assertJsonPath('data.secondary_muscles', $exercise->secondary_muscles)
        ->assertJsonPath('data.equipment', [])
        ->assertJsonMissingPath('data.id')
        ->assertJsonMissingPath('data.user_id');
});

test('the public exercise detail returns 404 for a custom exercise', function () {
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    $this->getJson("/api/exercises/{$exercise->uuid}")
        ->assertNotFound();
});

test('authenticated users can still access system exercise endpoints', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/exercises')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/exercises/{$exercise->uuid}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $exercise->uuid);
});

test('missing exercise details return a 404', function () {
    $this->getJson('/api/exercises/00000000-0000-0000-0000-000000000000')
        ->assertNotFound();
});

test('the exercise index ignores pagination parameters', function () {
    Exercise::factory()->count(3)->create();

    $this->getJson('/api/exercises?page=2&per_page=1')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

test('the exercise api does not expose write endpoints', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->postJson('/api/exercises')->assertMethodNotAllowed();
    $this->putJson('/api/exercises/1')->assertMethodNotAllowed();
    $this->deleteJson('/api/exercises/1')->assertMethodNotAllowed();

    $this->withToken($token)->postJson('/api/exercises')->assertMethodNotAllowed();
    $this->withToken($token)->putJson('/api/exercises/1')->assertMethodNotAllowed();
    $this->withToken($token)->deleteJson('/api/exercises/1')->assertMethodNotAllowed();
});
