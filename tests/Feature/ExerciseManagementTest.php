<?php

use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

test('admins can access the exercise dashboard pages', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();

    $this->actingAs($admin)
        ->get(route('exercises.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('exercises.create'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('exercises.show', $exercise))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('exercises.edit', $exercise))
        ->assertOk();
});

test('moderators can access view and edit pages only', function () {
    $moderator = moderatorUser();
    $exercise = Exercise::factory()->create();

    $this->actingAs($moderator)
        ->get(route('exercises.index'))
        ->assertOk();

    $this->actingAs($moderator)
        ->get(route('exercises.create'))
        ->assertRedirect(route('home'));

    $this->actingAs($moderator)
        ->get(route('exercises.show', $exercise))
        ->assertOk();

    $this->actingAs($moderator)
        ->get(route('exercises.edit', $exercise))
        ->assertOk();
});

test('regular users cannot access exercise pages', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $this->actingAs($user)
        ->get(route('exercises.index'))
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->get(route('exercises.create'))
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->get(route('exercises.show', $exercise))
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->get(route('exercises.edit', $exercise))
        ->assertRedirect(route('home'));
});

test('guests are redirected to login', function () {
    $exercise = Exercise::factory()->create();

    $this->get(route('exercises.index'))
        ->assertRedirect(route('login'));

    $this->get(route('exercises.create'))
        ->assertRedirect(route('login'));

    $this->get(route('exercises.show', $exercise))
        ->assertRedirect(route('login'));

    $this->get(route('exercises.edit', $exercise))
        ->assertRedirect(route('login'));
});

test('the dashboard navigation shows exercises for authorized users', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Exercises');
});

test('the dashboard navigation hides exercises for users without view permission', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findByName('dashboard', 'web'));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('exercises.index'))
        ->assertSee('My Exercises');
});

test('staff exercise detail and edit pages return 404 for custom exercises', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    $this->actingAs($admin)
        ->get(route('exercises.show', $exercise))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('exercises.edit', $exercise))
        ->assertNotFound();
});
