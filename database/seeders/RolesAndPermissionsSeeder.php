<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the dashboard and exercise permissions and assign them to roles.
     */
    public function run(): void
    {
        $dashboard = Permission::findOrCreate('dashboard', 'web');

        $viewExercises = Permission::findOrCreate('exercises.view', 'web');
        $createExercises = Permission::findOrCreate('exercises.create', 'web');
        $updateExercises = Permission::findOrCreate('exercises.update', 'web');
        $deleteExercises = Permission::findOrCreate('exercises.delete', 'web');

        $viewRoutines = Permission::findOrCreate('routines.view', 'web');
        $createRoutines = Permission::findOrCreate('routines.create', 'web');
        $updateRoutines = Permission::findOrCreate('routines.update', 'web');
        $deleteRoutines = Permission::findOrCreate('routines.delete', 'web');

        foreach ([RoleName::Superuser, RoleName::Admin, RoleName::Moderator] as $roleName) {
            Role::findOrCreate($roleName->value, 'web')
                ->givePermissionTo($dashboard);
        }

        $adminRole = Role::findByName(RoleName::Admin->value, 'web');
        $adminRole->givePermissionTo([
            $viewExercises,
            $createExercises,
            $updateExercises,
            $deleteExercises,
            $viewRoutines,
            $createRoutines,
            $updateRoutines,
            $deleteRoutines,
        ]);

        $moderatorRole = Role::findByName(RoleName::Moderator->value, 'web');
        $moderatorRole->givePermissionTo([
            $viewExercises,
            $updateExercises,
            $viewRoutines,
            $updateRoutines,
        ]);

        $superuserRole = Role::findByName(RoleName::Superuser->value, 'web');

        $superuserRole->syncPermissions(
            Permission::query()->where('guard_name', $superuserRole->guard_name)->get(),
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
