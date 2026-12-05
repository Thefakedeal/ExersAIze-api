<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use Livewire\Livewire;

test('a user can create a custom routine with system and owned custom exercises', function () {
    $user = User::factory()->create();
    $systemExercise = Exercise::factory()->create();
    $customExercise = Exercise::factory()->custom($user)->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form')
        ->set('name', 'My Full Body')
        ->set('description', 'My routine.')
        ->set('selectedExercises', [$customExercise->id, $systemExercise->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('custom-routines.index'));

    $routine = $user->routines()->sole();

    expect($routine->name)->toBe('My Full Body')
        ->and($routine->isCustom())->toBeTrue()
        ->and($routine->uuid)->toBeUuid()
        ->and($routine->exercises()->pluck('exercises.id')->all())
        ->toBe([$customExercise->id, $systemExercise->id]);
});

test('an owner can update their custom routine and sync its exercises', function () {
    $user = User::factory()->create();
    $first = Exercise::factory()->create();
    $second = Exercise::factory()->custom($user)->create();
    $routine = Routine::factory()->custom($user)->create(['name' => 'My Routine']);
    $routine->syncExercises([$first->id]);

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form', ['routine' => $routine])
        ->assertSet('name', 'My Routine')
        ->assertSet('selectedExercises', [$first->id])
        ->set('description', 'Updated description.')
        ->set('selectedExercises', [$second->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('custom-routines.index'));

    $this->assertDatabaseHas('routines', [
        'id' => $routine->id,
        'name' => 'My Routine',
        'description' => 'Updated description.',
        'user_id' => $user->id,
    ]);
    $this->assertDatabaseHas('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $second->id]);
    $this->assertDatabaseMissing('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $first->id]);
});

test('editing another users custom routine returns 404', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form', ['routine' => $routine])
        ->assertNotFound();
});

test('editing a system routine through the custom form returns 404', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form', ['routine' => $routine])
        ->assertNotFound();
});

test('the custom routine exercise picker shows system and owned custom exercises only', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    Exercise::factory()->create(['name' => 'System Exercise']);
    Exercise::factory()->custom($user)->create(['name' => 'My Exercise']);
    Exercise::factory()->custom($otherUser)->create(['name' => 'Other User Exercise']);

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form')
        ->assertSee('System Exercise')
        ->assertSee('My Exercise')
        ->assertDontSee('Other User Exercise');
});

test('the custom routine form rejects another users custom exercise', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form')
        ->set('name', 'Invalid Routine')
        ->set('selectedExercises', [$exercise->id])
        ->call('save')
        ->assertHasErrors(['selectedExercises.0']);

    $this->assertDatabaseCount('routines', 0);
});

test('the custom routine form rejects a duplicate name owned by the same user', function () {
    $user = User::factory()->create();
    Routine::factory()->custom($user)->create(['name' => 'Duplicate Name']);

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form')
        ->set('name', 'Duplicate Name')
        ->call('save')
        ->assertHasErrors(['name']);

    expect($user->routines()->count())->toBe(1);
});

test('the custom routine form rejects duplicate exercise ids', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form')
        ->set('name', 'Duplicate Exercises')
        ->set('selectedExercises', [$exercise->id, $exercise->id])
        ->call('save')
        ->assertHasErrors(['selectedExercises']);

    $this->assertDatabaseCount('routines', 0);
});

test('custom routine exercises can be sorted before saving', function () {
    $user = User::factory()->create();
    $exercises = Exercise::factory()->count(3)->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-form')
        ->set('name', 'Ordered Routine')
        ->set('selectedExercises', $exercises->modelKeys())
        ->call('sortExercise', $exercises[2]->id, 0)
        ->assertSet('selectedExercises', [$exercises[2]->id, $exercises[0]->id, $exercises[1]->id])
        ->call('save')
        ->assertHasNoErrors();

    $routine = $user->routines()->sole();

    expect($routine->exercises()->pluck('exercises.id')->all())
        ->toBe([$exercises[2]->id, $exercises[0]->id, $exercises[1]->id]);
});
