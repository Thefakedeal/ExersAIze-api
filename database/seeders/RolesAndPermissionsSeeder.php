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
     * Seed the dashboard permission and assign it to the roles that may access it.
     */
    public function run(): void
    {
        $dashboard = Permission::findOrCreate('dashboard', 'web');

        foreach ([RoleName::Superuser, RoleName::Admin, RoleName::Moderator] as $roleName) {
            Role::findOrCreate($roleName->value, 'web')
                ->givePermissionTo($dashboard);
        }

        $superuserRole = Role::findByName(RoleName::Superuser->value, 'web');

        $superuserRole->syncPermissions(
            Permission::query()->where('guard_name', $superuserRole->guard_name)->get(),
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
