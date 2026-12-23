<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions
        $permissions = [
            'view dashboard',

            'view users',
            'create users',
            'edit users',
            'delete users',

            'view roles',
            'create roles',
            'edit roles',
            'delete roles',

            'view permissions',
            'create permissions',
            'edit permissions',
            'delete permissions',

            'view posts',
            'create posts',
            'edit posts',
            'delete posts',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // Create Roles
        $supAdmin = Role::firstOrCreate([
            'name' => 'sup_admin',
            'guard_name' => 'web',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $subAdmin = Role::firstOrCreate([
            'name' => 'sub_admin',
            'guard_name' => 'web',
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        // Super Admin & Admin get all permissions
        $allPermissions = Permission::all();

        $supAdmin->syncPermissions($allPermissions);
        $admin->syncPermissions($allPermissions);

        // Sub Admin gets limited permissions
        $subAdmin->syncPermissions([
            'view dashboard',
            'view users',
            'create users',
            'edit users',
            'view posts',
            'create posts',
            'edit posts',
        ]);

        // Normal User gets limited permissions
        $userRole->syncPermissions([
            'view dashboard',
            'view posts',
        ]);

        // Create 4 Users and Assign Roles
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@gmail.com',
                'password' => '123456',
                'role' => $supAdmin,
            ],
            [
                'name' => 'Admin',
                'email' => 'admin@gmail.com',
                'password' => '123456',
                'role' => $admin,
            ],
            [
                'name' => 'Sub Admin',
                'email' => 'subadmin@gmail.com',
                'password' => '123456',
                'role' => $subAdmin,
            ],
            [
                'name' => 'Normal User',
                'email' => 'user@gmail.com',
                'password' => '123456',
                'role' => $userRole,
            ],
        ];

        foreach ($users as $userData) {

            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make($userData['password']),
                ]
            );

            // Assign Role
            $user->syncRoles([$userData['role']]);
        }

        // Clear permission cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
