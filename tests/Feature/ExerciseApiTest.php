<?php

use App\Models\Exercise;
use App\Models\User;

test('unauthenticated users can list all exercises', function () {
    Exercise::factory()->count(3)->create();

    $response = $this->getJson('/api/exercises');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'description', 'exercise_type', 'categories', 'track_options', 'created_at', 'updated_at'],
            ],
        ])
        ->assertJsonCount(3, 'data')
        ->assertJsonMissingPath('links')
        ->assertJsonMissingPath('meta');
});

test('unauthenticated users can retrieve a single exercise', function () {
    $exercise = Exercise::factory()->create();

    $response = $this->getJson("/api/exercises/{$exercise->id}");

    $response->assertOk()
        ->assertJsonPath('data.id', $exercise->id)
        ->assertJsonPath('data.name', $exercise->name)
        ->assertJsonPath('data.exercise_type', $exercise->exercise_type->value)
        ->assertJsonPath('data.categories', $exercise->categories)
        ->assertJsonPath('data.track_options', $exercise->track_options);
});

test('authenticated users can still access exercise endpoints', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/exercises')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/exercises/{$exercise->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $exercise->id);
});

test('missing exercise details return a 404', function () {
    $this->getJson('/api/exercises/999999')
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
