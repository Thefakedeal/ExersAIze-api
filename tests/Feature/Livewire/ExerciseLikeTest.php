<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use Livewire\Livewire;

test('a user can like and unlike an exercise with updated counts', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->create();
    $otherUser->likedExercises()->attach($exercise);

    Livewire::actingAs($user)
        ->test('exercises.exercise-like-button', [
            'exerciseId' => $exercise->id,
            'likeCount' => 1,
        ])
        ->assertSet('liked', false)
        ->call('toggle')
        ->assertSet('liked', true)
        ->assertSet('likeCount', 2)
        ->assertDispatched('exercise-like-toggled')
        ->call('toggle')
        ->assertSet('liked', false)
        ->assertSet('likeCount', 1);

    $this->assertDatabaseMissing('exercise_likes', [
        'user_id' => $user->id,
        'exercise_id' => $exercise->id,
    ]);
    $this->assertDatabaseHas('exercise_likes', [
        'user_id' => $otherUser->id,
        'exercise_id' => $exercise->id,
    ]);
});

test('liking an exercise is shared by the user and exercise relations', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($user)
        ->test('exercises.exercise-like-button', ['exerciseId' => $exercise->id])
        ->call('toggle')
        ->assertSet('liked', true);

    expect($user->likedExercises()->sole()->is($exercise))->toBeTrue();
    expect($exercise->likers->sole()->is($user))->toBeTrue();
});

test('a guest receives 403 when attempting to like an exercise', function () {
    $exercise = Exercise::factory()->create();

    Livewire::test('exercises.exercise-like-button', ['exerciseId' => $exercise->id])
        ->call('toggle')
        ->assertForbidden();

    $this->assertDatabaseCount('exercise_likes', 0);
});

test('liking an unknown exercise returns 404', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('exercises.exercise-like-button', ['exerciseId' => 999999])
        ->call('toggle')
        ->assertNotFound();
});

test('liking does not change routine exercise associations', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();
    $routine = Routine::factory()->create();
    $routine->syncExercises([$exercise->id]);

    Livewire::actingAs($user)
        ->test('exercises.exercise-like-button', ['exerciseId' => $exercise->id])
        ->call('toggle');

    expect($routine->exercises()->pluck('exercises.id')->all())->toBe([$exercise->id]);
});

test('routine selections do not change exercise likes', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();
    $admin->likedExercises()->attach($exercise);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Empty Routine')
        ->set('selectedExercises', [])
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('exercise_likes', [
        'user_id' => $admin->id,
        'exercise_id' => $exercise->id,
    ]);
});

test('the routine form renders the current users liked state', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();
    $admin->likedExercises()->attach($exercise);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->assertSee($exercise->name)
        ->assertSeeHtml('aria-pressed="true"')
        ->assertSeeHtml('aria-label="Unlike exercise"');
});
