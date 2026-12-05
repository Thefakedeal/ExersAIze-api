<?php

use App\Models\Routine;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

test('the index lists routines with pagination', function () {
    $admin = adminUser();

    foreach (range(1, 12) as $index) {
        Routine::factory()->create(['name' => sprintf('Routine %02d', $index)]);
    }

    Livewire::actingAs($admin)
        ->test('routines.routine-index')
        ->assertOk()
        ->assertSee('Routine 01')
        ->assertSee('Routine 10')
        ->assertDontSee('Routine 11');
});

test('the index filters by search term', function () {
    $admin = adminUser();
    Routine::factory()->create(['name' => 'Alpha Routine']);
    Routine::factory()->create(['name' => 'Beta Routine']);

    Livewire::actingAs($admin)
        ->test('routines.routine-index')
        ->set('search', 'alpha')
        ->assertSee('Alpha Routine')
        ->assertDontSee('Beta Routine');
});

test('admins can delete routines with confirmation', function () {
    $admin = adminUser();
    $routine = Routine::factory()->create();

    Livewire::actingAs($admin)
        ->test('routines.routine-index')
        ->assertSee($routine->name)
        ->assertSeeHtml('wire:confirm="Are you sure you want to delete this routine?"')
        ->call('delete', $routine->id)
        ->assertDispatched('routine-deleted');

    $this->assertModelMissing($routine);
});

test('staff cannot delete a custom routine through the system routine index', function () {
    $admin = adminUser();
    $routine = Routine::factory()->custom(User::factory()->create())->create();

    Livewire::actingAs($admin)
        ->test('routines.routine-index')
        ->call('delete', $routine->id)
        ->assertNotFound();

    $this->assertModelExists($routine);
});

test('deleting a routine requires the delete permission', function () {
    $moderator = moderatorUser();
    $routine = Routine::factory()->create();

    Livewire::actingAs($moderator)
        ->test('routines.routine-index')
        ->call('delete', $routine->id)
        ->assertForbidden();

    $this->assertModelExists($routine);
});

test('the create and delete actions are hidden from moderators', function () {
    $moderator = moderatorUser();
    $routine = Routine::factory()->create();

    Livewire::actingAs($moderator)
        ->test('routines.routine-index')
        ->assertSeeHtml('href="'.route('routines.show', $routine).'"')
        ->assertSeeHtml('href="'.route('routines.edit', $routine).'"')
        ->assertDontSee('New routine')
        ->assertDontSeeHtml('wire:click="delete('.$routine->id.')"');
});

test('all actions are hidden from users without routine permissions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    Livewire::actingAs($user)
        ->test('routines.routine-index')
        ->assertSee($routine->name)
        ->assertDontSee('New routine')
        ->assertDontSeeHtml('href="'.route('routines.show', $routine).'"')
        ->assertDontSeeHtml('href="'.route('routines.edit', $routine).'"')
        ->assertDontSeeHtml('wire:click="delete('.$routine->id.')"');
});
