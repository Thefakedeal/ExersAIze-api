<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

test('a user can register and receive an access token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'correct-horse-battery',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'message',
            'user' => ['id', 'name', 'email'],
            'token',
            'token_type',
        ])
        ->assertJsonPath('user.name', 'Jane Doe')
        ->assertJsonPath('user.email', 'jane@example.com')
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.remember_token');

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect(Hash::check('correct-horse-battery', $user->password))->toBeTrue();

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_type' => User::class,
        'tokenable_id' => $user->id,
        'name' => 'mobile',
    ]);

    expect(PersonalAccessToken::findToken($response->json('token')))->not->toBeNull();

    $this->withToken($response->json('token'))
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('id', $user->id);
});

test('registration requires valid and unique user data', function () {
    $this->postJson('/api/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);

    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/register', [
        'name' => 'Jane Doe',
        'email' => 'taken@example.com',
        'password' => 'short',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);

    $this->postJson('/api/register', [
        'name' => 'Jane Doe',
        'email' => 'not-an-email',
        'password' => 'correct-horse-battery',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('a user can log in and receive an access token', function () {
    $user = User::factory()->create([
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
        'device_name' => 'Pixel',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'user' => ['id', 'name', 'email'],
            'token',
            'token_type',
        ])
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonMissingPath('user.password');

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_type' => User::class,
        'tokenable_id' => $user->id,
        'name' => 'Pixel',
    ]);

    $this->withToken($response->json('token'))
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('id', $user->id);
});

test('login rejects incorrect credentials', function () {
    User::factory()->create([
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ]);

    $this->postJson('/api/login', [
        'email' => 'jane@example.com',
        'password' => 'wrong-password',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'The provided credentials are incorrect.');

    $this->postJson('/api/login', [
        'email' => 'unknown@example.com',
        'password' => 'secret-password',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'The provided credentials are incorrect.');

    expect(PersonalAccessToken::count())->toBe(0);
});

test('login validates the required credentials', function () {
    $this->postJson('/api/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);

    $this->postJson('/api/login', [
        'email' => 'not-an-email',
        'password' => 'secret-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('logout revokes only the current access token', function () {
    $user = User::factory()->create();
    $currentToken = $user->createToken('current-device')->plainTextToken;
    $otherToken = $user->createToken('other-device')->plainTextToken;

    $this->withToken($currentToken)
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    expect(PersonalAccessToken::findToken($currentToken))->toBeNull();
    expect(PersonalAccessToken::findToken($otherToken))->not->toBeNull();
    $this->assertDatabaseCount('personal_access_tokens', 1);
});

test('logout requires authentication', function () {
    $this->postJson('/api/logout')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('requests with an invalid access token are rejected with 401', function () {
    $this->withToken('not-a-real-token')
        ->getJson('/api/user')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
