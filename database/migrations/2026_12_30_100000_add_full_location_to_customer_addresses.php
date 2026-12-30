<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['union_name', 'city_corporation', 'pouroshova', 'word_number'];

    /** Customers pick the same places as shops do, and an order remembers all of it. */
    public function up(): void
    {
        foreach (['addresses', 'checkouts'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                foreach (self::COLUMNS as $column) {
                    $t->string($column)->nullable();
                }
            });
        }

        Schema::table('addresses', fn (Blueprint $t) => $t->boolean('is_profile')->default(false)); // the one on the profile page
    }

    public function down(): void
    {
        Schema::table('addresses', fn (Blueprint $t) => $t->dropColumn([...self::COLUMNS, 'is_profile']));
        Schema::table('checkouts', fn (Blueprint $t) => $t->dropColumn(self::COLUMNS));
    }
};
