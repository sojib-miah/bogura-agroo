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
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // ============================================================
        // PERMISSIONS
        // ============================================================
        $permissions = [
            // Dashboard
            'view dashboard',

            // Users
            'view users',
            'create users',
            'edit users',
            'delete users',

            // Roles
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',

            // Permissions
            'view permissions',
            'create permissions',
            'edit permissions',
            'delete permissions',

            // Posts (existing)
            'view posts',
            'create posts',
            'edit posts',
            'delete posts',

            // ============ NEW: Marketplace ============
            // Vendors
            'view vendors',
            'create vendors',
            'edit vendors',
            'delete vendors',
            'approve vendors',
            'manage commission',

            // Categories
            'view categories',
            'create categories',
            'edit categories',
            'delete categories',

            // Brands
            'view brands',
            'create brands',
            'edit brands',
            'delete brands',

            // Products
            'view products',
            'create products',
            'edit products',
            'delete products',

            // Orders
            'view orders',
            'edit orders',
            'delete orders',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        // ============================================================
        // ROLES
        // ============================================================
        $supAdmin = Role::firstOrCreate(['name' => 'sup_admin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $subAdmin = Role::firstOrCreate(['name' => 'sub_admin', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        // NEW: vendor role
        $vendorRole = Role::firstOrCreate(['name' => 'vendor', 'guard_name' => 'web']);

        // ============================================================
        // ROLE → PERMISSION ASSIGNMENT
        // ============================================================

        // Super Admin & Admin — all permissions
        $allPermissions = Permission::all();
        $supAdmin->syncPermissions($allPermissions);
        $admin->syncPermissions($allPermissions);

        // Sub Admin — limited
        $subAdmin->syncPermissions([
            'view dashboard',
            'view users',
            'create users',
            'edit users',
            'view posts',
            'create posts',
            'edit posts',
            'view vendors',
            'view categories',
            'view brands',
            'view products',
            'view orders',
        ]);

        // Vendor — নিজের প্রোডাক্ট ও অর্ডার
        $vendorRole->syncPermissions([
            'view dashboard',
            'view products',
            'create products',
            'edit products',
            'delete products',
            'view orders',
        ]);

        // Normal User (customer)
        $userRole->syncPermissions([
            'view dashboard',
            'view posts',
        ]);

        // ============================================================
        // USERS
        // ============================================================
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
            [
                'name' => 'Demo Vendor',
                'email' => 'vendor@gmail.com',
                'password' => '123456',
                'role' => $vendorRole,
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

            $user->syncRoles([$userData['role']]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}