<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('the seeder creates the dashboard and exercise permissions on the web guard', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $dashboard = Permission::findByName('dashboard', 'web');

    expect($dashboard->name)->toBe('dashboard');
    expect($dashboard->guard_name)->toBe('web');

    foreach (['exercises.view', 'exercises.create', 'exercises.update', 'exercises.delete'] as $permissionName) {
        expect(Permission::findByName($permissionName, 'web'))->not->toBeNull();
    }
});

test('the dashboard permission is assigned to the elevated roles', function (RoleName $role) {
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::findByName($role->value, 'web')->hasPermissionTo('dashboard'))->toBeTrue();
})->with([
    'superuser' => RoleName::Superuser,
    'admin' => RoleName::Admin,
    'moderator' => RoleName::Moderator,
]);

test('users without an elevated role do not receive dashboard or exercise access', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();

    expect($user->can('dashboard'))->toBeFalse();
    expect($user->can('exercises.view'))->toBeFalse();
    expect($user->can('exercises.create'))->toBeFalse();
    expect($user->can('exercises.update'))->toBeFalse();
    expect($user->can('exercises.delete'))->toBeFalse();
});

test('admin receives full exercise permissions and moderator receives view and update', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = Role::findByName(RoleName::Admin->value, 'web');
    $moderator = Role::findByName(RoleName::Moderator->value, 'web');

    expect($admin->hasPermissionTo('exercises.view'))->toBeTrue();
    expect($admin->hasPermissionTo('exercises.create'))->toBeTrue();
    expect($admin->hasPermissionTo('exercises.update'))->toBeTrue();
    expect($admin->hasPermissionTo('exercises.delete'))->toBeTrue();

    expect($moderator->hasPermissionTo('exercises.view'))->toBeTrue();
    expect($moderator->hasPermissionTo('exercises.update'))->toBeTrue();
    expect($moderator->hasPermissionTo('exercises.create'))->toBeFalse();
    expect($moderator->hasPermissionTo('exercises.delete'))->toBeFalse();
});

test('running the seeder more than once does not duplicate roles or permissions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Permission::query()->where('name', 'dashboard')->count())->toBe(1);
    foreach (['exercises.view', 'exercises.create', 'exercises.update', 'exercises.delete'] as $permissionName) {
        expect(Permission::query()->where('name', $permissionName)->count())->toBe(1);
    }
    expect(Role::query()->whereIn('name', [
        RoleName::Superuser->value,
        RoleName::Admin->value,
        RoleName::Moderator->value,
    ])->count())->toBe(3);
});

test('the seeder creates the routine permissions on the web guard', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    foreach (['routines.view', 'routines.create', 'routines.update', 'routines.delete'] as $permissionName) {
        $permission = Permission::findByName($permissionName, 'web');

        expect($permission)->not->toBeNull()
            ->and($permission->guard_name)->toBe('web');
    }
});

test('admin receives full routine permissions and moderator receives view and update', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = Role::findByName(RoleName::Admin->value, 'web');
    $moderator = Role::findByName(RoleName::Moderator->value, 'web');

    expect($admin->hasPermissionTo('routines.view'))->toBeTrue();
    expect($admin->hasPermissionTo('routines.create'))->toBeTrue();
    expect($admin->hasPermissionTo('routines.update'))->toBeTrue();
    expect($admin->hasPermissionTo('routines.delete'))->toBeTrue();

    expect($moderator->hasPermissionTo('routines.view'))->toBeTrue();
    expect($moderator->hasPermissionTo('routines.update'))->toBeTrue();
    expect($moderator->hasPermissionTo('routines.create'))->toBeFalse();
    expect($moderator->hasPermissionTo('routines.delete'))->toBeFalse();
});

test('running the seeder more than once does not duplicate routine permissions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(RolesAndPermissionsSeeder::class);

    foreach (['routines.view', 'routines.create', 'routines.update', 'routines.delete'] as $permissionName) {
        expect(Permission::query()->where('name', $permissionName)->count())->toBe(1);
    }
});
