<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

test('admins can access the routine dashboard pages', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();

    $this->actingAs($admin)->get(route('routines.index'))->assertOk();
    $this->actingAs($admin)->get(route('routines.create'))->assertOk();
    $this->actingAs($admin)->get(route('routines.show', $routine))->assertOk();
    $this->actingAs($admin)->get(route('routines.edit', $routine))->assertOk();
});

test('moderators can access view and edit pages only', function () {
    $moderator = moderatorUser();
    $routine = Routine::factory()->create();

    $this->actingAs($moderator)->get(route('routines.index'))->assertOk();
    $this->actingAs($moderator)->get(route('routines.create'))->assertRedirect(route('home'));
    $this->actingAs($moderator)->get(route('routines.show', $routine))->assertOk();
    $this->actingAs($moderator)->get(route('routines.edit', $routine))->assertOk();
});

test('regular users cannot access routine pages', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    $this->actingAs($user)->get(route('routines.index'))->assertRedirect(route('home'));
    $this->actingAs($user)->get(route('routines.create'))->assertRedirect(route('home'));
    $this->actingAs($user)->get(route('routines.show', $routine))->assertRedirect(route('home'));
    $this->actingAs($user)->get(route('routines.edit', $routine))->assertRedirect(route('home'));
});

test('guests are redirected to login', function () {
    $routine = Routine::factory()->create();

    $this->get(route('routines.index'))->assertRedirect(route('login'));
    $this->get(route('routines.create'))->assertRedirect(route('login'));
    $this->get(route('routines.show', $routine))->assertRedirect(route('login'));
    $this->get(route('routines.edit', $routine))->assertRedirect(route('login'));
});

test('the routine show page lists linked exercises in their saved order', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();
    $first = Exercise::factory()->create(['name' => 'Bench Press']);
    $second = Exercise::factory()->create(['name' => 'Squat']);
    $routine->syncExercises([$second->id, $first->id]);

    $this->actingAs($admin)
        ->get(route('routines.show', $routine))
        ->assertOk()
        ->assertSee($routine->name)
        ->assertSeeInOrder(['Squat', 'Bench Press'])
        ->assertSeeHtml('href="'.route('exercises.show', $first).'"');
});

test('the admin routine index shows only system routines', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'System Routine']);
    Routine::factory()->custom(User::factory()->create())->create(['name' => 'Custom Routine']);

    $this->actingAs($admin)
        ->get(route('routines.index'))
        ->assertOk()
        ->assertSee('System Routine')
        ->assertDontSee('Custom Routine');
});

test('staff routine detail and edit pages return 404 for custom routines', function () {
    $admin = adminUser();
    $routine = Routine::factory()->custom(User::factory()->create())->create();

    $this->actingAs($admin)
        ->get(route('routines.show', $routine))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('routines.edit', $routine))
        ->assertNotFound();
});

test('the dashboard navigation shows routines for authorized users', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Routines');
});

test('the dashboard navigation hides routines for users without view permission', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findByName('dashboard', 'web'));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSeeHtml('href="'.route('routines.index').'"')
        ->assertSee('My Routines');
});
