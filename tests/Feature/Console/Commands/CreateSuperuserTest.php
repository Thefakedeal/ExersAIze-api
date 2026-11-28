<?php

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('creates a superuser with every permission', function () {
    Permission::create(['name' => 'users.manage']);
    Permission::create(['name' => 'roles.manage']);

    $this->artisan('users:create-superuser', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])
        ->expectsOutputToContain('Superuser [jane@example.com] created successfully.')
        ->assertSuccessful();

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect(Hash::check('secret-password', $user->password))->toBeTrue();
    expect($user->hasRole(RoleName::Superuser))->toBeTrue();
    expect($user->hasAllPermissions(['users.manage', 'roles.manage']))->toBeTrue();
});

test('prompts for missing credentials', function () {
    $this->artisan('users:create-superuser')
        ->expectsQuestion('Name', 'Jane Doe')
        ->expectsQuestion('Email', 'jane@example.com')
        ->expectsQuestion('Password', 'secret-password')
        ->assertSuccessful();

    $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

    expect(Hash::check('secret-password', $user->password))->toBeTrue();
    expect($user->hasRole(RoleName::Superuser))->toBeTrue();
});

test('rejects invalid input without creating a user or role', function () {
    $this->artisan('users:create-superuser', [
        'name' => 'Jane Doe',
        'email' => 'not-an-email',
        'password' => 'short',
    ])
        ->expectsOutputToContain('The email field must be a valid email address.')
        ->expectsOutputToContain('The password field must be at least 8 characters.')
        ->assertFailed();

    expect(User::query()->where('email', 'not-an-email')->exists())->toBeFalse();
    expect(Role::query()->where('name', RoleName::Superuser->value)->exists())->toBeFalse();
});

test('does not modify an existing user without the superuser role', function () {
    $user = User::factory()->create([
        'email' => 'jane@example.com',
        'password' => 'original-password',
    ]);

    $this->artisan('users:create-superuser', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])
        ->expectsOutputToContain('already exists')
        ->assertFailed();

    $user->refresh();

    expect(User::query()->where('email', 'jane@example.com')->count())->toBe(1);
    expect($user->hasRole(RoleName::Superuser))->toBeFalse();
    expect(Hash::check('original-password', $user->password))->toBeTrue();
    expect(Role::query()->where('name', RoleName::Superuser->value)->exists())->toBeFalse();
});

test('syncs new permissions for an existing superuser', function () {
    $this->artisan('users:create-superuser', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])->assertSuccessful();

    $permission = Permission::create(['name' => 'reports.view']);

    $this->artisan('users:create-superuser', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])
        ->expectsOutputToContain('is already a superuser')
        ->assertSuccessful();

    $role = Role::findByName(RoleName::Superuser->value);

    expect($role->hasPermissionTo($permission))->toBeTrue();
    expect(User::query()->where('email', 'jane@example.com')->count())->toBe(1);
});
