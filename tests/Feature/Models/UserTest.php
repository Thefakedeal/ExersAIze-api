<?php

use App\Enums\RoleName;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('a user can be assigned a role with permissions', function () {
    $permission = Permission::create(['name' => 'users.manage']);
    $role = Role::create(['name' => RoleName::Admin->value]);
    $role->givePermissionTo($permission);
    $user = User::factory()->create();

    $user->assignRole($role);

    expect($user->hasRole(RoleName::Admin))->toBeTrue();
    expect($user->hasPermissionTo($permission))->toBeTrue();
    expect($user->can('users.manage'))->toBeTrue();
});

test('a superuser is granted every ability through the gate', function () {
    Role::create(['name' => RoleName::Superuser->value]);
    $user = User::factory()->create();
    $user->assignRole(RoleName::Superuser);

    expect($user->isSuperuser())->toBeTrue();
    expect($user->can('permissions.not.yet.defined'))->toBeTrue();
    expect($user->canAny(['permissions.not.yet.defined']))->toBeTrue();
});

test('a user without the superuser role is not granted unknown abilities', function () {
    $user = User::factory()->create();

    expect($user->can('permissions.not.yet.defined'))->toBeFalse();
    expect($user->canAny(['permissions.not.yet.defined']))->toBeFalse();
});
