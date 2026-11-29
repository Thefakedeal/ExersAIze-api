<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

test('a user can log in with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ]);

    $this->post('/login', [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('login rejects incorrect credentials', function () {
    User::factory()->create([
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ]);

    $this->from('/login')->post('/login', [
        'email' => 'jane@example.com',
        'password' => 'wrong-password',
    ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email'])
        ->assertSessionHasInput('email', 'jane@example.com');

    $this->assertGuest();
});

test('login validates the required credentials', function () {
    $this->from('/login')->post('/login', [])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email', 'password']);
});

test('a user can register and be signed in', function () {
    $this->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])
        ->assertRedirect(route('home'));

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect(Hash::check('correct-horse-battery', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('registration requires valid and unique user data', function () {
    $this->from('/register')->post('/register', [])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['name', 'email', 'password']);

    User::factory()->create(['email' => 'taken@example.com']);

    $this->from('/register')->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'taken@example.com',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['email', 'password']);

    $this->from('/register')->post('/register', [
        'name' => 'Jane Doe',
        'email' => 'not-an-email',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['email']);
});

test('a user can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('logout requires authentication', function () {
    $this->post('/logout')
        ->assertRedirect(route('login'));
});

test('authenticated users are redirected away from the login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/login')
        ->assertRedirect(route('home'));
});

test('authenticated users are redirected away from the register page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/register')
        ->assertRedirect(route('home'));
});

test('users with dashboard access are redirected to the dashboard after login', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create([
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ]);
    $user->assignRole(RoleName::Admin);

    $this->post('/login', [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('users with dashboard access are redirected away from the login page', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin);

    $this->actingAs($user)
        ->get('/login')
        ->assertRedirect(route('dashboard'));
});

test('users with dashboard access are redirected away from the register page', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin);

    $this->actingAs($user)
        ->get('/register')
        ->assertRedirect(route('dashboard'));
});
