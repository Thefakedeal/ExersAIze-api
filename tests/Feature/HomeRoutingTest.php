<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

test('guests see the public welcome screen', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertViewIs('welcome')
        ->assertSee(route('login'))
        ->assertSee(route('register'))
        ->assertDontSee('Log out');
});

test('guests are redirected from the dashboard to the login page', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('authenticated users without dashboard access see the user home screen', function () {
    $this->withoutVite();

    $user = User::factory()->create(['name' => 'Jane Doe']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertViewIs('home')
        ->assertSee('Jane Doe')
        ->assertSee('Log out')
        ->assertSee(route('logout'))
        ->assertDontSee(route('dashboard'));
});

test('authenticated users without dashboard access are redirected from the dashboard to the home screen', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('home'))
        ->assertSessionHas('warning');
});

test('users with dashboard access are redirected from the home route to the dashboard', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleName::Admin);

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

test('the dashboard renders for users with the dashboard permission', function () {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create(['name' => 'Jane Doe']);
    $user->assignRole(RoleName::Admin);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('Jane Doe')
        ->assertSee('Log out');
});

test('the superuser role bypasses permission checks for the dashboard', function () {
    $this->withoutVite();

    Role::findOrCreate(RoleName::Superuser->value, 'web');

    $user = User::factory()->create();
    $user->assignRole(RoleName::Superuser);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard');
});

test('the elevated roles receive dashboard access', function (RoleName $role) {
    $this->withoutVite();
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard');
})->with([
    'superuser' => RoleName::Superuser,
    'admin' => RoleName::Admin,
    'moderator' => RoleName::Moderator,
]);
