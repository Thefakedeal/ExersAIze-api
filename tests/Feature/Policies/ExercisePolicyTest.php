<?php

use App\Models\Exercise;
use App\Models\User;

test('an owner can view update and delete their custom exercise', function () {
    $owner = User::factory()->create();
    $exercise = Exercise::factory()->custom($owner)->create();

    expect($owner->can('view', $exercise))->toBeTrue()
        ->and($owner->can('update', $exercise))->toBeTrue()
        ->and($owner->can('delete', $exercise))->toBeTrue();
});

test('a non-owner cannot view update or delete another users custom exercise', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $exercise = Exercise::factory()->custom($owner)->create();

    expect($otherUser->can('view', $exercise))->toBeFalse()
        ->and($otherUser->can('update', $exercise))->toBeFalse()
        ->and($otherUser->can('delete', $exercise))->toBeFalse();
});

test('system exercises are visible without staff permissions', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    expect($user->can('view', $exercise))->toBeTrue()
        ->and($user->can('update', $exercise))->toBeFalse()
        ->and($user->can('delete', $exercise))->toBeFalse();
});

test('staff permissions control system exercise updates and deletion', function () {
    $admin = adminUser();
    $moderator = moderatorUser();
    $exercise = Exercise::factory()->create();

    expect($admin->can('update', $exercise))->toBeTrue()
        ->and($admin->can('delete', $exercise))->toBeTrue()
        ->and($moderator->can('update', $exercise))->toBeTrue()
        ->and($moderator->can('delete', $exercise))->toBeFalse();
});

test('staff cannot manage another users custom exercise through the policy', function () {
    $admin = adminUser();
    $owner = User::factory()->create();
    $exercise = Exercise::factory()->custom($owner)->create();

    expect($admin->can('view', $exercise))->toBeFalse()
        ->and($admin->can('update', $exercise))->toBeFalse()
        ->and($admin->can('delete', $exercise))->toBeFalse();
});

test('the superuser gate bypass applies to the exercise policy', function () {
    $superuser = superuser();
    $owner = User::factory()->create();
    $exercise = Exercise::factory()->custom($owner)->create();

    expect($superuser->can('view', $exercise))->toBeTrue()
        ->and($superuser->can('update', $exercise))->toBeTrue()
        ->and($superuser->can('delete', $exercise))->toBeTrue();
});
