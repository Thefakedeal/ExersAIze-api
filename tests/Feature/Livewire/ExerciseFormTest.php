<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\User;
use Livewire\Livewire;

test('admins can create a valid exercise', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Bench Press')
        ->set('description', 'Barbell horizontal press.')
        ->set('exerciseType', ExerciseType::Strength->value)
        ->set('categories', [ExerciseCategory::Chest->value])
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('exercises.index'));

    $this->assertDatabaseHas('exercises', [
        'name' => 'Bench Press',
        'exercise_type' => ExerciseType::Strength->value,
    ]);
});

test('moderators can update an exercise', function () {
    $moderator = moderatorUser();
    $exercise = Exercise::factory()->create([
        'name' => 'Old Name',
        'exercise_type' => ExerciseType::Strength->value,
    ]);

    Livewire::actingAs($moderator)
        ->test('exercises.exercise-form', ['exercise' => $exercise])
        ->set('name', 'Updated Name')
        ->set('description', $exercise->description ?? '')
        ->set('exerciseType', $exercise->exercise_type->value)
        ->set('categories', $exercise->categories)
        ->set('trackOptions', $exercise->track_options)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('exercises.index'));

    $this->assertDatabaseHas('exercises', [
        'id' => $exercise->id,
        'name' => 'Updated Name',
    ]);
});

test('duplicate names are rejected', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'Bench Press']);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Bench Press')
        ->set('exerciseType', ExerciseType::Strength->value)
        ->set('categories', [ExerciseCategory::Chest->value])
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->call('save')
        ->assertHasErrors(['name']);
});

test('invalid categories and tracking options are rejected', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Invalid Exercise')
        ->set('exerciseType', ExerciseType::Strength->value)
        ->set('categories', ['not-a-category'])
        ->set('trackOptions', ['not-an-option'])
        ->call('save')
        ->assertHasErrors(['categories.0', 'trackOptions.0']);
});

test('empty or duplicate arrays are rejected', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Bad Arrays')
        ->set('exerciseType', ExerciseType::Strength->value)
        ->set('categories', [])
        ->set('trackOptions', [ExerciseTrackOption::Reps->value, ExerciseTrackOption::Reps->value])
        ->call('save')
        ->assertHasErrors(['categories', 'trackOptions']);
});

test('creating an exercise requires the create permission', function () {
    $moderator = moderatorUser();

    Livewire::actingAs($moderator)
        ->test('exercises.exercise-form')
        ->set('name', 'Unauthorized')
        ->set('exerciseType', ExerciseType::Strength->value)
        ->set('categories', [ExerciseCategory::Chest->value])
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->call('save')
        ->assertForbidden();
});

test('a custom exercise name does not block a system exercise with the same name', function () {
    $admin = adminUser();
    Exercise::factory()->custom(User::factory()->create())->create(['name' => 'Shared Name']);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Shared Name')
        ->set('exerciseType', ExerciseType::Strength->value)
        ->set('categories', [ExerciseCategory::Chest->value])
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('exercises.index'));

    $this->assertDatabaseHas('exercises', ['name' => 'Shared Name', 'user_id' => null]);
});

test('staff cannot edit custom exercises through the staff form', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form', ['exercise' => $exercise])
        ->assertNotFound();
});
