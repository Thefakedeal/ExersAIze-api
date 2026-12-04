<?php

use App\Models\Exercise;
use App\Models\User;
use Livewire\Livewire;

test('the custom index lists only the authenticated users exercises', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedExercise = Exercise::factory()->custom($user)->create(['name' => 'My Exercise']);
    Exercise::factory()->custom($otherUser)->create(['name' => 'Other User Exercise']);
    Exercise::factory()->create(['name' => 'System Exercise']);

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-index')
        ->assertOk()
        ->assertSee($ownedExercise->name)
        ->assertDontSee('Other User Exercise')
        ->assertDontSee('System Exercise');
});

test('the custom index searches only the users own exercises', function () {
    $user = User::factory()->create();
    Exercise::factory()->custom($user)->create(['name' => 'Bench Press']);
    Exercise::factory()->custom($user)->create(['name' => 'Squat']);

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-index')
        ->set('search', 'bench')
        ->assertSee('Bench Press')
        ->assertDontSee('Squat');
});

test('an owner can delete their custom exercise', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create();

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-index')
        ->call('delete', $exercise->id)
        ->assertDispatched('custom-exercise-deleted');

    $this->assertModelMissing($exercise);
});

test('deleting another users custom exercise returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-index')
        ->call('delete', $exercise->id)
        ->assertNotFound();

    $this->assertModelExists($exercise);
});
