<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A shop's own books: its customers and suppliers, sales over the counter, purchases, and every taka in and out. */
    public function up(): void
    {
        Schema::create('parties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // customer, supplier
            $t->string('name', 100);
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('address', 300)->nullable();
            $t->string('note', 500)->nullable();
            $t->decimal('opening', 12, 2)->default(0); // due before the shop started using these books
            $t->timestamps();
            $t->unique(['vendor_id', 'type', 'phone']);
        });

        Schema::create('bills', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('party_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('bills')->cascadeOnDelete(); // the bill a return belongs to
            $t->string('type', 20); // sale, sale_return, waiver, purchase, purchase_return
            $t->unsignedInteger('no');
            $t->date('date');
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('extra', 12, 2)->default(0); // delivery and the like
            $t->decimal('total', 12, 2);
            $t->string('note', 500)->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->unique(['vendor_id', 'type', 'no']);
            $t->index(['vendor_id', 'date']);
        });

        Schema::create('bill_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_item_id')->nullable()->constrained('bill_items')->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('variant_id')->nullable();
            $t->string('name');
            $t->string('variant_name')->nullable();
            $t->string('unit', 20)->nullable();
            $t->decimal('quantity', 12, 3);
            $t->decimal('price', 12, 2);
            $t->decimal('cost', 12, 2)->nullable(); // what one cost the shop when it was sold
            $t->decimal('total', 12, 2);
        });

        Schema::create('cash_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $t->string('account', 10); // cash, bkash, nagad, rocket, bank
            $t->string('kind', 20);
            $t->decimal('amount', 12, 2); // positive = money came in
            $t->foreignId('party_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('bill_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->uuid('pair')->nullable(); // joins the two halves of a transfer
            $t->string('category', 40)->nullable();
            $t->string('note', 300)->nullable();
            $t->date('date');
            $t->timestamps();
            $t->index(['vendor_id', 'date']);
        });

        // What an online item cost the shop on the day it was ordered
        Schema::table('order_items', fn (Blueprint $t) => $t->decimal('cost', 12, 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('cost'));
        foreach (['cash_entries', 'bill_items', 'bills', 'parties'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
