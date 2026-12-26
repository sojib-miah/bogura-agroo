<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Shop info
            $table->string('shop_name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();

            // Contact
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            // ============ Bangladesh Geography ============
            $table->string('division')->nullable();          // Dhaka, Chattogram, ...
            $table->string('district')->nullable();          // Bogura, Dhaka, ...
            $table->string('upozilla')->nullable();          // উপজেলা
            $table->string('union_name')->nullable();        // ইউনিয়ন
            $table->string('city_corporation')->nullable();  // সিটি কর্পোরেশন
            $table->string('pouroshova')->nullable();        // পৌরসভা
            $table->string('word_number')->nullable();       // ওয়ার্ড নম্বর
            $table->string('ward')->nullable();              // ওয়ার্ড (বিকল্প)
            $table->text('address')->nullable();             // বিস্তারিত ঠিকানা
            $table->string('postcode')->nullable();
            $table->string('country')->default('Bangladesh');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // ============ Business info ============
            $table->string('nid_number')->nullable();
            $table->string('trade_license')->nullable();
            $table->string('tin_number')->nullable();        // করদাতা শনাক্তকরণ
            $table->string('bin_number')->nullable();        // ব্যবসার শনাক্তকরণ

            // ============ Platform ============
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->decimal('commission_rate', 5, 2)->default(10.00);
            $table->decimal('rating', 3, 2)->default(0);
            $table->integer('total_reviews')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_verified')->default(false);

            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};