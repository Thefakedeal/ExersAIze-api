<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Enums\Muscle;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;
use Livewire\Livewire;

test('admins can create a valid exercise', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Bench Press')
        ->set('description', 'Barbell horizontal press.')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [Muscle::Triceps->value])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('exercises.index'));

    $this->assertDatabaseHas('exercises', [
        'name' => 'Bench Press',
        'exercise_type' => ExerciseType::Weighted->value,
        'category' => ExerciseCategory::Strength->value,
        'primary_muscle' => Muscle::Chest->value,
    ]);
});

test('moderators can update an exercise', function () {
    $moderator = moderatorUser();
    $exercise = Exercise::factory()->create([
        'name' => 'Old Name',
        'exercise_type' => ExerciseType::Weighted->value,
    ]);

    Livewire::actingAs($moderator)
        ->test('exercises.exercise-form', ['exercise' => $exercise])
        ->set('name', 'Updated Name')
        ->set('description', $exercise->description ?? '')
        ->set('exerciseType', $exercise->exercise_type->value)
        ->set('category', $exercise->category->value)
        ->set('trackOptions', $exercise->track_options)
        ->set('primaryMuscle', $exercise->primary_muscle?->value)
        ->set('secondaryMuscles', $exercise->secondary_muscles ?? [])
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
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [])
        ->call('save')
        ->assertHasErrors(['name']);
});

test('invalid category, muscles and tracking options are rejected', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Invalid Exercise')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', 'not-a-category')
        ->set('trackOptions', ['not-an-option'])
        ->set('primaryMuscle', 'not-a-muscle')
        ->set('secondaryMuscles', ['not-a-muscle'])
        ->call('save')
        ->assertHasErrors(['category', 'trackOptions.0', 'primaryMuscle', 'secondaryMuscles.0']);
});

test('duplicate tracking options and secondary muscles are rejected', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Bad Arrays')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value, ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [Muscle::Triceps->value, Muscle::Triceps->value])
        ->call('save')
        ->assertHasErrors(['trackOptions', 'secondaryMuscles']);
});

test('a primary muscle is required', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Missing Primary Muscle')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('secondaryMuscles', [])
        ->call('save')
        ->assertHasErrors(['primaryMuscle']);
});

test('creating an exercise requires the create permission', function () {
    $moderator = moderatorUser();

    Livewire::actingAs($moderator)
        ->test('exercises.exercise-form')
        ->set('name', 'Unauthorized')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [])
        ->call('save')
        ->assertForbidden();
});

test('a custom exercise name does not block a system exercise with the same name', function () {
    $admin = adminUser();
    Exercise::factory()->custom(User::factory()->create())->create(['name' => 'Shared Name']);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Shared Name')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('exercises.index'));

    $this->assertDatabaseHas('exercises', ['name' => 'Shared Name', 'user_id' => null]);
});

test('admins can assign equipment to an exercise', function () {
    $admin = adminUser();
    $barbell = Equipment::factory()->create(['name' => 'Barbell']);
    $bench = Equipment::factory()->create(['name' => 'Bench']);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form')
        ->set('name', 'Weighted Press')
        ->set('exerciseType', ExerciseType::Weighted->value)
        ->set('category', ExerciseCategory::Strength->value)
        ->set('trackOptions', [ExerciseTrackOption::Reps->value])
        ->set('primaryMuscle', Muscle::Chest->value)
        ->set('secondaryMuscles', [])
        ->set('equipment', [$barbell->id, $bench->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('exercises.index'));

    $exercise = Exercise::query()->where('name', 'Weighted Press')->sole();

    expect($exercise->equipment->pluck('id')->sort()->values()->all())
        ->toBe(collect([$barbell->id, $bench->id])->sort()->values()->all());
});

test('staff cannot edit custom exercises through the staff form', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-form', ['exercise' => $exercise])
        ->assertNotFound();
});
