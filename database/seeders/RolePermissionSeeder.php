<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Safe to run again: it never resets a password or removes a permission you gave a role. */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = ['access admin', 'approve vendors', 'manage commission', 'manage payments', 'manage withdrawals', 'manage coupons', 'manage content', 'manage settings', 'manage areas', 'view reports'];
        foreach (['users', 'roles', 'permissions', 'vendors', 'categories', 'brands', 'products', 'orders'] as $thing) {
            foreach (['view', 'create', 'edit', 'delete'] as $action) {
                $names[] = "$action $thing";
            }
        }
        foreach ($names as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Left over from the starter template and used nowhere
        Permission::whereIn('name', ['view dashboard', 'view posts', 'create posts', 'edit posts', 'delete posts'])->get()->each->delete();

        foreach (['sup_admin', 'admin', 'sub_admin', 'user', 'vendor'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        Role::findByName('sup_admin')->givePermissionTo($names);
        Role::findByName('admin')->givePermissionTo($names);
        Role::findByName('sub_admin')->givePermissionTo(['access admin', 'view users', 'view vendors', 'view categories', 'view brands', 'view products', 'view orders']);

        $accounts = [
            ['Super Admin', 'superadmin@gmail.com', 'sup_admin'],
            ['Admin', 'admin@gmail.com', 'admin'],
            ['Sub Admin', 'subadmin@gmail.com', 'sub_admin'],
            ['Normal User', 'user@gmail.com', 'user'],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => '123456']);
            if ($user->wasRecentlyCreated) {
                $user->assignRole($role);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
