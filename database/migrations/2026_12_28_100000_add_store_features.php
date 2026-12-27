<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_followers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['vendor_id', 'user_id']);
        });

        // People waiting for a sold-out product
        Schema::create('stock_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['product_id', 'user_id']);
        });

        // One conversation is one customer with one shop
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('from_shop');
            $t->text('body');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'user_id', 'id']);
        });

        Schema::table('coupons', fn (Blueprint $t) => $t->boolean('is_public')->default(false));

        // When followers were told about it, so they hear about each product once
        Schema::table('products', fn (Blueprint $t) => $t->timestamp('announced_at')->nullable());
        DB::table('products')->update(['announced_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('announced_at'));
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn('is_public'));
        Schema::dropIfExists('messages');
        Schema::dropIfExists('stock_alerts');
        Schema::dropIfExists('shop_followers');
    }
};
