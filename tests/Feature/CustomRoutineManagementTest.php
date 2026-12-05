<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;

test('any authenticated user can access their custom routine pages', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create();

    $this->actingAs($user)
        ->get(route('custom-routines.index'))
        ->assertOk()
        ->assertSee('My Routines');

    $this->actingAs($user)
        ->get(route('custom-routines.create'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('custom-routines.show', $routine))
        ->assertOk()
        ->assertSee($routine->name);

    $this->actingAs($user)
        ->get(route('custom-routines.edit', $routine))
        ->assertOk();
});

test('guests are redirected from custom routine pages to login', function () {
    $routine = Routine::factory()->custom(User::factory()->create())->create();

    $this->get(route('custom-routines.index'))->assertRedirect(route('login'));
    $this->get(route('custom-routines.create'))->assertRedirect(route('login'));
    $this->get(route('custom-routines.show', $routine))->assertRedirect(route('login'));
    $this->get(route('custom-routines.edit', $routine))->assertRedirect(route('login'));
});

test('custom routine detail and edit pages return 404 for another users routine', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create();

    $this->actingAs($user)
        ->get(route('custom-routines.show', $routine))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('custom-routines.edit', $routine))
        ->assertNotFound();
});

test('custom routine pages return 404 for system routines', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    $this->actingAs($user)
        ->get(route('custom-routines.show', $routine))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('custom-routines.edit', $routine))
        ->assertNotFound();
});

test('the custom routine show page lists linked exercises in their saved order', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create();
    $first = Exercise::factory()->create(['name' => 'Bench Press']);
    $second = Exercise::factory()->custom($user)->create(['name' => 'My Squat']);
    $routine->syncExercises([$second->id, $first->id]);

    $this->actingAs($user)
        ->get(route('custom-routines.show', $routine))
        ->assertOk()
        ->assertSeeInOrder(['My Squat', 'Bench Press']);
});

test('custom routine details escape user-provided content', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create([
        'name' => '<script>alert(1)</script>',
        'description' => '<img src=x onerror=alert(1)>',
    ]);

    $this->actingAs($user)
        ->get(route('custom-routines.show', $routine))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});
