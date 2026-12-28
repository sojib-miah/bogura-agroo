<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /** A site that is already running gets the new permission here; a new one gets it from RolePermissionSeeder. */
    public function up(): void
    {
        if (Role::doesntExist()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('manage areas', 'web');
        Role::whereIn('name', ['sup_admin', 'admin'])->get()->each->givePermissionTo('manage areas');
    }

    public function down(): void
    {
        Permission::where('name', 'manage areas')->get()->each->delete();
    }
};
