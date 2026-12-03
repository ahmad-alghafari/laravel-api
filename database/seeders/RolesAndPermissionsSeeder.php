<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = Guard::getDefaultName(User::class);

        $permissions = [
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'permissions.view',
            'permissions.create',
            'permissions.update',
            'permissions.delete',
            'users.access.view',
            'users.roles.assign',
            'users.permissions.assign',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, $guard);
        }

        Role::findOrCreate('super-admin', $guard);

        $adminRole = Role::findOrCreate('admin', $guard);
        $adminRole->syncPermissions($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
