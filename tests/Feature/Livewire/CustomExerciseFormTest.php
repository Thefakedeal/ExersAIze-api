<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Enums\Muscle;
use App\Models\Exercise;
use App\Models\User;
use Livewire\Livewire;

test('a user can create their own custom exercise without staff permissions', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-form')
        ->set('name', 'My Bench Press')
        ->set('description', 'My variation.')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [Muscle::Triceps->value])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('custom-exercises.index'));

    $exercise = $user->exercises()->sole();

    expect($exercise->name)->toBe('My Bench Press')
        ->and($exercise->isCustom())->toBeTrue()
        ->and($exercise->uuid)->toBeUuid()
        ->and($exercise->primary_muscle)->toBe(Muscle::Chest)
        ->and($exercise->secondary_muscles)->toBe([Muscle::Triceps->value]);
});

test('an owner can update their custom exercise without changing its name', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->custom($user)->create(['name' => 'My Exercise']);

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-form', ['exercise' => $exercise])
        ->set('description', 'Updated description.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('custom-exercises.index'));

    $this->assertDatabaseHas('exercises', [
        'id' => $exercise->id,
        'name' => 'My Exercise',
        'description' => 'Updated description.',
        'user_id' => $user->id,
    ]);
});

test('editing another users custom exercise returns 404', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($otherUser)->create();

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-form', ['exercise' => $exercise])
        ->assertNotFound();
});

test('editing a system exercise through the custom form returns 404', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-form', ['exercise' => $exercise])
        ->assertNotFound();
});

test('the custom form rejects a duplicate name owned by the same user', function () {
    $user = User::factory()->create();
    Exercise::factory()->custom($user)->create(['name' => 'Duplicate Name']);

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-form')
        ->set('name', 'Duplicate Name')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [])
        ->call('save')
        ->assertHasErrors(['name']);
});

test('the custom form rejects invalid empty and duplicate values', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('custom-exercises.custom-exercise-form')
        ->set('name', 'Invalid Exercise')
        ->set('exerciseType', 'invalid')
        ->set('category', 'invalid')
        ->set('trackOptions', [ExerciseTrackOption::Reps->value, ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', '')
        ->set('secondaryMuscles', [Muscle::Triceps->value, Muscle::Triceps->value])
        ->call('save')
        ->assertHasErrors(['exerciseType', 'category', 'trackOptions', 'primaryMuscle', 'secondaryMuscles']);

    $this->assertDatabaseCount('exercises', 0);
});
