<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();

            // ============ Basic ============
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();

            // ============ Identifiers ============
            $table->string('sku')->unique()->nullable();        // Stock Keeping Unit
            $table->string('part_no')->nullable();               // Manufacturer part no
            $table->string('product_code')->nullable();          // Internal code
            $table->string('barcode')->nullable();               // EAN/UPC
            $table->string('model_number')->nullable();          // Model no
            $table->string('hsn_code')->nullable();              // HSN code (tax)

            // ============ Pricing ============
            $table->decimal('price', 12, 2);
            $table->decimal('compare_price', 12, 2)->nullable();
            $table->decimal('cost_price', 12, 2)->nullable();
            $table->decimal('special_price', 12, 2)->nullable();
            $table->timestamp('special_price_start')->nullable();
            $table->timestamp('special_price_end')->nullable();

            // ============ Tax ============
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->boolean('tax_included')->default(false);

            // ============ Stock ============
            $table->integer('stock_quantity')->default(0);
            $table->integer('low_stock_threshold')->default(5);
            $table->boolean('manage_stock')->default(true);
            $table->boolean('in_stock')->default(true);
            $table->boolean('backorders')->default(false);

            // ============ Shipping ============
            $table->decimal('weight', 10, 3)->nullable();
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();
            $table->boolean('free_shipping')->default(false);
            $table->decimal('shipping_cost', 12, 2)->nullable();

            // ============ Warranty ============
            $table->string('warranty_type')->nullable();         // manufacturer / seller / none
            $table->string('warranty_duration')->nullable();     // e.g. "1 year"
            $table->text('warranty_details')->nullable();

            // ============ Media ============
            $table->string('thumbnail')->nullable();
            $table->string('video_url')->nullable();

            // ============ Status ============
            $table->enum('status', ['active', 'inactive', 'draft'])->default('active');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_new')->default(true);
            $table->boolean('is_best_seller')->default(false);
            $table->boolean('is_returnable')->default(false);
            $table->integer('return_days')->nullable();

            // ============ SEO ============
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();

            // ============ Analytics ============
            $table->integer('views_count')->default(0);
            $table->integer('sales_count')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};