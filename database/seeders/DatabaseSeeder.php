<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, AreaSeeder::class]);

        // Sample shops and products are for trying the site out, never for the live one
        if (! app()->isProduction()) {
            $this->call(MarketplaceSeeder::class);
        }
    }
}
