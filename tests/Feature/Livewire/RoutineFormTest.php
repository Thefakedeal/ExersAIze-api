<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('admins can create a routine with exercises', function () {
    $admin = adminUser();
    $exercises = Exercise::factory()->count(2)->create();

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Full Body')
        ->set('description', 'A balanced routine.')
        ->set('selectedExercises', $exercises->modelKeys())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    $routine = Routine::query()->where('name', 'Full Body')->firstOrFail();

    $this->assertDatabaseHas('routines', [
        'id' => $routine->id,
        'description' => 'A balanced routine.',
    ]);
    expect($routine->exercises()->count())->toBe(2);
});

test('a routine can be created without exercises', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Empty Routine')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    $routine = Routine::query()->where('name', 'Empty Routine')->firstOrFail();

    expect($routine->exercises()->count())->toBe(0);
});

test('moderators can update a routine and sync its exercises', function () {
    $moderator = moderatorUser();
    $first = Exercise::factory()->create();
    $second = Exercise::factory()->create();
    $routine = Routine::factory()->create(['name' => 'Old Routine']);
    $routine->syncExercises([$first->id]);

    Livewire::actingAs($moderator)
        ->test('routines.routine-form', ['routine' => $routine])
        ->assertSet('name', 'Old Routine')
        ->assertSet('selectedExercises', [$first->id])
        ->set('name', 'Updated Routine')
        ->set('selectedExercises', [$second->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    $this->assertDatabaseHas('routines', [
        'id' => $routine->id,
        'name' => 'Updated Routine',
    ]);
    $this->assertDatabaseHas('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $second->id]);
    $this->assertDatabaseMissing('exercise_routine', ['routine_id' => $routine->id, 'exercise_id' => $first->id]);
});

test('the exercise picker filters by search term', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'Bench Press']);
    Exercise::factory()->create(['name' => 'Squat']);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->assertSee('Bench Press')
        ->assertSee('Squat')
        ->set('search', 'bench')
        ->assertSee('Bench Press')
        ->assertDontSee('Squat');
});

test('the exercise picker paginates the catalog', function () {
    $admin = adminUser();

    foreach (range(1, 12) as $index) {
        Exercise::factory()->create(['name' => sprintf('Exercise %02d', $index)]);
    }

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->assertSee('Exercise 01')
        ->assertSee('Exercise 10')
        ->assertDontSee('Exercise 11')
        ->call('gotoPage', 2)
        ->assertSee('Exercise 11')
        ->assertSee('Exercise 12')
        ->assertDontSee('Exercise 01');
});

test('selected exercises survive a search filter', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'Bench Press']);
    $squat = Exercise::factory()->create(['name' => 'Squat']);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Filtered Routine')
        ->set('selectedExercises', [$squat->id])
        ->set('search', 'bench')
        ->assertSet('selectedExercises', [$squat->id])
        ->assertSeeHtml('aria-label="Remove Squat"')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    $routine = Routine::query()->where('name', 'Filtered Routine')->firstOrFail();

    expect($routine->exercises()->pluck('id')->all())->toBe([$squat->id]);
});

test('selected exercises can be removed from the picker', function () {
    $admin = adminUser();
    $bench = Exercise::factory()->create(['name' => 'Bench Press']);
    $squat = Exercise::factory()->create(['name' => 'Squat']);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Removal Routine')
        ->set('selectedExercises', [$bench->id, $squat->id])
        ->call('removeExercise', $bench->id)
        ->assertSet('selectedExercises', [$squat->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    $routine = Routine::query()->where('name', 'Removal Routine')->firstOrFail();

    expect($routine->exercises()->pluck('id')->all())->toBe([$squat->id]);
});

test('created routines keep the selected exercise order', function () {
    $admin = adminUser();
    $exercises = Exercise::factory()->count(3)->create();
    $orderedIds = [$exercises[1]->id, $exercises[2]->id, $exercises[0]->id];

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Ordered Routine')
        ->set('selectedExercises', $orderedIds)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    $routine = Routine::query()->where('name', 'Ordered Routine')->firstOrFail();

    expect($routine->exercises()->pluck('exercises.id')->all())->toBe($orderedIds);
});

test('editing a routine loads exercises in their saved order', function () {
    $moderator = moderatorUser();
    $exercises = Exercise::factory()->count(3)->create();
    $routine = Routine::factory()->create();
    $routine->syncExercises([$exercises[2]->id, $exercises[0]->id, $exercises[1]->id]);

    Livewire::actingAs($moderator)
        ->test('routines.routine-form', ['routine' => $routine])
        ->assertSet('selectedExercises', [$exercises[2]->id, $exercises[0]->id, $exercises[1]->id]);
});

test('the exercise order can be changed with drag and drop sorting', function () {
    $moderator = moderatorUser();
    $exercises = Exercise::factory()->count(3)->create();
    $routine = Routine::factory()->create();
    $routine->syncExercises([$exercises[0]->id, $exercises[1]->id, $exercises[2]->id]);

    Livewire::actingAs($moderator)
        ->test('routines.routine-form', ['routine' => $routine])
        ->call('sortExercise', $exercises[2]->id, 0)
        ->assertSet('selectedExercises', [$exercises[2]->id, $exercises[0]->id, $exercises[1]->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('routines.index'));

    expect($routine->refresh()->exercises()->pluck('exercises.id')->all())->toBe([
        $exercises[2]->id,
        $exercises[0]->id,
        $exercises[1]->id,
    ]);
});

test('adding an exercise appends it to the end of the order', function () {
    $moderator = moderatorUser();
    $existing = Exercise::factory()->count(2)->create();
    $added = Exercise::factory()->create();
    $routine = Routine::factory()->create();
    $orderedIds = [$existing[1]->id, $existing[0]->id];
    $routine->syncExercises($orderedIds);

    Livewire::actingAs($moderator)
        ->test('routines.routine-form', ['routine' => $routine])
        ->set('selectedExercises', [...$orderedIds, $added->id])
        ->call('save')
        ->assertHasNoErrors();

    expect($routine->refresh()->exercises()->pluck('exercises.id')->all())->toBe([
        $existing[1]->id,
        $existing[0]->id,
        $added->id,
    ]);
});

test('removing an exercise preserves the order of the remaining exercises', function () {
    $moderator = moderatorUser();
    $exercises = Exercise::factory()->count(3)->create();
    $routine = Routine::factory()->create();
    $routine->syncExercises([$exercises[2]->id, $exercises[0]->id, $exercises[1]->id]);

    Livewire::actingAs($moderator)
        ->test('routines.routine-form', ['routine' => $routine])
        ->call('removeExercise', $exercises[0]->id)
        ->assertSet('selectedExercises', [$exercises[2]->id, $exercises[1]->id])
        ->call('save')
        ->assertHasNoErrors();

    expect($routine->refresh()->exercises()->pluck('exercises.id')->all())->toBe([
        $exercises[2]->id,
        $exercises[1]->id,
    ]);
});

test('the staff exercise picker hides custom exercises', function () {
    $admin = adminUser();
    Exercise::factory()->create(['name' => 'System Exercise']);
    Exercise::factory()->custom(User::factory()->create())->create(['name' => 'Custom Exercise']);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->assertSee('System Exercise')
        ->assertDontSee('Custom Exercise');
});

test('staff cannot add a custom exercise to a system routine', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->custom(User::factory()->create())->create();

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Invalid System Routine')
        ->set('selectedExercises', [$exercise->id])
        ->call('save')
        ->assertHasErrors(['selectedExercises.0']);

    $this->assertDatabaseCount('routines', 0);
});

test('a custom routine name does not block the same system routine name', function () {
    $admin = adminUser();
    Routine::factory()->custom(User::factory()->create())->create(['name' => 'Shared Name']);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Shared Name')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('routines', ['name' => 'Shared Name', 'user_id' => null]);
});

test('editing a custom routine through the staff form returns 404', function () {
    $admin = adminUser();
    $routine = Routine::factory()->custom(User::factory()->create())->create();

    Livewire::actingAs($admin)
        ->test('routines.routine-form', ['routine' => $routine])
        ->assertNotFound();
});

test('duplicate names are rejected', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'Full Body']);

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Full Body')
        ->call('save')
        ->assertHasErrors(['name']);
});

test('unknown exercise ids are rejected', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Invalid Routine')
        ->set('selectedExercises', [999999])
        ->call('save')
        ->assertHasErrors(['selectedExercises.0']);
});

test('duplicate exercise ids are rejected', function () {
    $admin = adminUser();
    $exercise = Exercise::factory()->create();

    Livewire::actingAs($admin)
        ->test('routines.routine-form')
        ->set('name', 'Duplicate Routine')
        ->set('selectedExercises', [$exercise->id, $exercise->id])
        ->call('save')
        ->assertHasErrors(['selectedExercises']);
});

test('creating a routine requires the create permission', function () {
    $moderator = moderatorUser();

    Livewire::actingAs($moderator)
        ->test('routines.routine-form')
        ->set('name', 'Unauthorized Routine')
        ->call('save')
        ->assertForbidden();
});

test('updating a routine requires the update permission', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    Livewire::actingAs($user)
        ->test('routines.routine-form', ['routine' => $routine])
        ->set('name', 'Unauthorized Update')
        ->call('save')
        ->assertForbidden();

    $this->assertDatabaseHas('routines', ['id' => $routine->id, 'name' => $routine->name]);
});
