<?php

use App\Models\Routine;
use App\Models\User;

test('an owner can view update and delete their custom routine', function () {
    $owner = User::factory()->create();
    $routine = Routine::factory()->custom($owner)->create();

    expect($owner->can('view', $routine))->toBeTrue()
        ->and($owner->can('update', $routine))->toBeTrue()
        ->and($owner->can('delete', $routine))->toBeTrue();
});

test('a non-owner cannot view update or delete another users custom routine', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $routine = Routine::factory()->custom($owner)->create();

    expect($otherUser->can('view', $routine))->toBeFalse()
        ->and($otherUser->can('update', $routine))->toBeFalse()
        ->and($otherUser->can('delete', $routine))->toBeFalse();
});

test('system routines are visible without staff permissions', function () {
    $user = User::factory()->create();
    $routine = Routine::factory()->create();

    expect($user->can('view', $routine))->toBeTrue()
        ->and($user->can('update', $routine))->toBeFalse()
        ->and($user->can('delete', $routine))->toBeFalse();
});

test('staff permissions control system routine updates and deletion', function () {
    $admin = adminUser();
    $moderator = moderatorUser();
    $routine = Routine::factory()->create();

    expect($admin->can('update', $routine))->toBeTrue()
        ->and($admin->can('delete', $routine))->toBeTrue()
        ->and($moderator->can('update', $routine))->toBeTrue()
        ->and($moderator->can('delete', $routine))->toBeFalse();
});

test('staff cannot manage another users custom routine through the policy', function () {
    $admin = adminUser();
    $owner = User::factory()->create();
    $routine = Routine::factory()->custom($owner)->create();

    expect($admin->can('view', $routine))->toBeFalse()
        ->and($admin->can('update', $routine))->toBeFalse()
        ->and($admin->can('delete', $routine))->toBeFalse();
});

test('the superuser gate bypass applies to the routine policy', function () {
    $superuser = superuser();
    $owner = User::factory()->create();
    $routine = Routine::factory()->custom($owner)->create();

    expect($superuser->can('view', $routine))->toBeTrue()
        ->and($superuser->can('update', $routine))->toBeTrue()
        ->and($superuser->can('delete', $routine))->toBeTrue();
});
