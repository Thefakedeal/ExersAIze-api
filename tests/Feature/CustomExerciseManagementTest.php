<?php

use App\Models\Exercise;
use App\Models\User;

test('any authenticated user can access their custom exercise pages', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create();

    $this->actingAs($user)
        ->get(route('custom-exercises.index'))
        ->assertOk()
        ->assertSee('My Exercises');

    $this->actingAs($user)
        ->get(route('custom-exercises.create'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('custom-exercises.show', $exercise))
        ->assertOk()
        ->assertSee($exercise->name);

    $this->actingAs($user)
        ->get(route('custom-exercises.edit', $exercise))
        ->assertOk();
});

test('guests are redirected from custom exercise pages to login', function () {
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    $this->get(route('custom-exercises.index'))->assertRedirect(route('login'));
    $this->get(route('custom-exercises.create'))->assertRedirect(route('login'));
    $this->get(route('custom-exercises.show', $exercise))->assertRedirect(route('login'));
    $this->get(route('custom-exercises.edit', $exercise))->assertRedirect(route('login'));
});

test('custom exercise detail and edit pages return 404 for another users exercise', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    $this->actingAs($user)
        ->get(route('custom-exercises.show', $exercise))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('custom-exercises.edit', $exercise))
        ->assertNotFound();
});

test('custom exercise pages return 404 for system exercises', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $this->actingAs($user)
        ->get(route('custom-exercises.show', $exercise))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('custom-exercises.edit', $exercise))
        ->assertNotFound();
});

test('custom exercise details escape user-provided content', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create([
        'name' => '<script>alert(1)</script>',
        'description' => '<img src=x onerror=alert(1)>',
    ]);

    $this->actingAs($user)
        ->get(route('custom-exercises.show', $exercise))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});
