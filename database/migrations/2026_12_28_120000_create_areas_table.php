<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One tree: division > district > upazila, city or pouroshova; union sits under its upazila
        Schema::create('areas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('parent_id')->nullable();
            $t->string('type', 12);
            $t->string('name', 100);
            $t->string('bn_name', 100);
            $t->unsignedTinyInteger('wards')->nullable(); // wards are numbered from 1 up to this
            $t->index(['parent_id', 'type', 'name']);
            $t->index(['type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};
