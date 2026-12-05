<?php

use App\Models\Routine;
use App\Models\User;
use Livewire\Livewire;

test('the custom routine index lists only the authenticated users routines', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedRoutine = Routine::factory()->custom($user)->create(['name' => 'My Routine']);
    Routine::factory()->custom($otherUser)->create(['name' => 'Other User Routine']);
    Routine::factory()->create(['name' => 'System Routine']);

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-index')
        ->assertOk()
        ->assertSee($ownedRoutine->name)
        ->assertDontSee('Other User Routine')
        ->assertDontSee('System Routine');
});

test('the custom routine index searches only the users own routines', function () {
    $user = User::factory()->create();
    Routine::factory()->custom($user)->create(['name' => 'Morning Routine']);
    Routine::factory()->custom($user)->create(['name' => 'Evening Routine']);

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-index')
        ->set('search', 'morning')
        ->assertSee('Morning Routine')
        ->assertDontSee('Evening Routine');
});

test('an owner can delete their custom routine', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->custom($user)->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-index')
        ->call('delete', $routine->id)
        ->assertDispatched('custom-routine-deleted');

    $this->assertModelMissing($routine);
});

test('deleting another users custom routine returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($otherUser)->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-index')
        ->call('delete', $routine->id)
        ->assertNotFound();

    $this->assertModelExists($routine);
});

test('deleting a system routine through the custom index returns 404 and preserves it', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    Livewire::actingAs($user)
        ->test('custom-routines.custom-routine-index')
        ->call('delete', $routine->id)
        ->assertNotFound();

    $this->assertModelExists($routine);
});
