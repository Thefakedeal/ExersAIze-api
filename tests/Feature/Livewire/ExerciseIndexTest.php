<?php

use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\User;
use Livewire\Livewire;

test('the index lists exercises with pagination', function () {
    $admin = adminUser();
    Exercise::factory()->count(15)->create();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-index')
        ->assertOk()
        ->assertSeeHtml('Exercises');
});

test('the index filters by search term', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'Bench Press']);
    Exercise::factory()->create(['name' => 'Squat']);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-index')
        ->set('search', 'bench')
        ->assertSee('Bench Press')
        ->assertDontSee('Squat');
});

test('the index filters by exercise type', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'Bench Press', 'exercise_type' => ExerciseType::Strength->value]);
    Exercise::factory()->create(['name' => 'Pull-Up', 'exercise_type' => ExerciseType::Bodyweight->value]);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-index')
        ->set('type', ExerciseType::Bodyweight->value)
        ->assertSee('Pull-Up')
        ->assertDontSee('Bench Press');
});

test('delete is hidden from moderators', function () {
    $moderator = moderatorUser();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($moderator)
        ->test('exercises.exercise-index')
        ->assertSee($exercise->name)
        ->assertDontSeeHtml('wire:click="delete('.$exercise->id.')"');
});

test('admins can delete exercises with confirmation', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-index')
        ->assertSee($exercise->name)
        ->call('delete', $exercise->id)
        ->assertDispatched('exercise-deleted');

    $this->assertDatabaseMissing('exercises', ['id' => $exercise->id]);
});

test('deleting an exercise requires the delete permission', function () {
    $moderator = moderatorUser();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($moderator)
        ->test('exercises.exercise-index')
        ->call('delete', $exercise->id)
        ->assertForbidden();

    $this->assertDatabaseHas('exercises', ['id' => $exercise->id]);
});

test('the staff index hides custom exercises', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'System Exercise']);
    Exercise::factory()->custom(User::factory()->create())->create(['name' => 'Private Exercise']);

    Livewire::actingAs($admin)
        ->test('exercises.exercise-index')
        ->assertSee('System Exercise')
        ->assertDontSee('Private Exercise');
});

test('staff cannot delete custom exercises through the staff index', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    Livewire::actingAs($admin)
        ->test('exercises.exercise-index')
        ->call('delete', $exercise->id)
        ->assertNotFound();

    $this->assertModelExists($exercise);
});
