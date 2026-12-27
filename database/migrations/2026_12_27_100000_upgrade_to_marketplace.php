<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->change();
            $t->string('phone', 20)->nullable()->unique()->after('email');
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
        });

        Schema::table('site_settings', fn (Blueprint $t) => $t->json('data')->nullable());

        Schema::table('vendors', function (Blueprint $t) {
            // NULL = use the category rate, then the global rate
            $t->decimal('commission_rate', 5, 2)->nullable()->default(null)->change();
            $t->string('status_note')->nullable();
            $t->string('payout_method', 20)->nullable();
            $t->string('payout_account')->nullable();
            $t->string('payout_name')->nullable();
        });

        Schema::table('categories', fn (Blueprint $t) => $t->decimal('commission_rate', 5, 2)->nullable());

        Schema::table('products', function (Blueprint $t) {
            $t->string('unit', 20)->default('pcs');
            $t->json('specs')->nullable();
            $t->boolean('is_approved')->default(true);
            $t->decimal('rating', 3, 2)->default(0);
            $t->unsignedInteger('reviews_count')->default(0);
            $t->softDeletes();
            $t->index(['status', 'is_approved', 'category_id']);
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->decimal('price', 12, 2)->nullable();
            $t->integer('stock_quantity')->default(0);
            $t->timestamps();
        });

        Schema::create('checkouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('number', 30)->unique();
            $t->string('name');
            $t->string('phone', 20);
            $t->string('division', 40);
            $t->string('district', 40);
            $t->string('upozilla')->nullable();
            $t->text('address');
            $t->text('note')->nullable();
            $t->string('payment_method', 20);
            $t->string('payment_status', 20)->default('unpaid'); // unpaid, pending, paid, failed
            $t->string('payment_sender', 30)->nullable();
            $t->string('payment_trx', 60)->nullable();
            $t->foreignId('coupon_id')->nullable();
            $t->string('coupon_code', 40)->nullable();
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('total', 12, 2);
            $t->timestamps();
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->string('status', 20)->default('pending')->change();
            $t->foreignId('checkout_id')->nullable()->constrained()->cascadeOnDelete();
            $t->decimal('shipping_fee', 12, 2)->default(0);
            $t->decimal('tax_amount', 12, 2)->default(0);
            $t->decimal('seller_discount', 12, 2)->default(0);
            $t->decimal('platform_discount', 12, 2)->default(0);
            $t->decimal('total', 12, 2)->default(0);
            $t->string('cash_collector', 10)->default('platform');
            $t->string('courier')->nullable();
            $t->string('tracking_no')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->string('return_reason')->nullable();
            $t->string('return_status', 20)->nullable();  // requested, approved, rejected
            $t->string('refund_status', 10)->nullable();  // due, done
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->index(['vendor_id', 'status']);
        });

        Schema::table('order_items', function (Blueprint $t) {
            $t->foreignId('variant_id')->nullable();
            $t->string('variant_name')->nullable();
            $t->string('product_name')->nullable();
            $t->string('thumbnail')->nullable();
        });

        Schema::create('vendor_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20); // sale, return, withdrawal, adjustment
            $t->decimal('amount', 12, 2); // positive = platform owes the seller
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('withdrawals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 12, 2);
            $t->string('method', 20);
            $t->string('account');
            $t->string('account_name')->nullable();
            $t->string('status', 20)->default('pending'); // pending, paid, rejected
            $t->string('note')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 20);
            $t->string('division', 40);
            $t->string('district', 40);
            $t->string('upozilla')->nullable();
            $t->text('address');
            $t->timestamps();
        });

        Schema::create('wishlists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'product_id']);
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->text('reply')->nullable();
            $t->boolean('is_visible')->default(true);
            $t->timestamps();
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('question', 500);
            $t->text('answer')->nullable();
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->nullable()->constrained()->cascadeOnDelete(); // NULL = paid for by the platform
            $t->string('code', 40)->unique();
            $t->string('type', 10); // percent, fixed
            $t->decimal('value', 12, 2);
            $t->decimal('min_order', 12, 2)->default(0);
            $t->decimal('max_discount', 12, 2)->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->boolean('once_per_user')->default(true);
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('subtitle')->nullable();
            $t->string('image')->nullable();
            $t->string('link')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('contact');
            $t->string('subject')->nullable();
            $t->text('message');
            $t->boolean('is_read')->default(false);
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        // Font Awesome was replaced by a small SVG icon set
        foreach (['fa-solid fa-microchip' => 'cpu', 'fa-solid fa-shirt' => 'shirt', 'fa-solid fa-basket-shopping' => 'basket'] as $old => $new) {
            DB::table('categories')->where('icon', $old)->update(['icon' => $new]);
        }
        DB::table('categories')->where('icon', 'like', 'fa-%')->update(['icon' => 'tag']);
    }

    public function down(): void
    {
        foreach (['notifications', 'contact_messages', 'banners', 'coupons', 'questions', 'reviews', 'wishlists', 'addresses', 'withdrawals', 'vendor_transactions', 'product_variants'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['variant_id', 'variant_name', 'product_name', 'thumbnail']));
        Schema::table('orders', function (Blueprint $t) {
            $t->index('vendor_id'); // MySQL needs one for the foreign key once the composite index goes
            $t->dropIndex(['vendor_id', 'status']);
            $t->dropConstrainedForeignId('checkout_id');
            $t->dropColumn(['shipping_fee', 'tax_amount', 'seller_discount', 'platform_discount', 'total', 'cash_collector', 'courier', 'tracking_no', 'cancel_reason', 'return_reason', 'return_status', 'refund_status', 'shipped_at', 'completed_at']);
        });
        Schema::dropIfExists('checkouts');
        Schema::table('products', function (Blueprint $t) {
            $t->dropIndex(['status', 'is_approved', 'category_id']);
            $t->dropColumn(['unit', 'specs', 'is_approved', 'rating', 'reviews_count', 'deleted_at']);
        });
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('commission_rate'));
        Schema::table('vendors', fn (Blueprint $t) => $t->dropColumn(['status_note', 'payout_method', 'payout_account', 'payout_name']));
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn('data'));
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['phone']);
            $t->dropColumn(['phone', 'image', 'is_active']);
        });
    }
};
