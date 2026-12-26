<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MarketplaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Brands
        foreach (['Samsung', 'Walton', 'Xiaomi', 'Apple', 'HP'] as $b) {
            Brand::firstOrCreate(['slug' => \Str::slug($b)], ['name' => $b]);
        }

        // Categories
        $cats = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'icon' => 'fa-solid fa-microchip'],
            ['name' => 'Fashion', 'slug' => 'fashion', 'icon' => 'fa-solid fa-shirt'],
            ['name' => 'Grocery', 'slug' => 'grocery', 'icon' => 'fa-solid fa-basket-shopping'],
        ];
        foreach ($cats as $c) {
            Category::firstOrCreate(['slug' => $c['slug']], $c);
        }

        // Demo vendor (Bangladesh geography)
        $vendorUser = User::firstOrCreate(
            ['email' => 'vendor@gmail.com'],
            ['name' => 'Demo Vendor', 'password' => Hash::make('123456')]
        );
        if (!$vendorUser->hasRole('vendor')) {
            $vendorUser->assignRole('vendor');
        }

        $vendor = Vendor::firstOrCreate(
            ['slug' => 'demo-store'],
            [
                'user_id' => $vendorUser->id,
                'shop_name' => 'Demo Store',
                'status' => 'approved',
                'commission_rate' => 10.00,
                'division' => 'Rajshahi',
                'district' => 'Bogura',
                'upozilla' => 'Bogura Sadar',
                'union_name' => 'Shahjahanpur',
                'city_corporation' => 'Bogura',
                'pouroshova' => null,
                'word_number' => '5',
                'ward' => 'Ward 5',
                'address' => '123 Main Street, Bogura',
                'postcode' => '5800',
            ]
        );

        // Demo product (সব ফিচারসহ)
        $category = Category::first();
        $brand = Brand::first();

        Product::firstOrCreate(
            ['slug' => 'demo-product-1'],
            [
                'vendor_id' => $vendor->id,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'name' => 'Demo Product 1',
                'short_description' => 'এটি একটি ডেমো প্রোডাক্ট',
                'description' => '<p>বিস্তারিত বর্ণনা</p>',
                'sku' => 'SKU-001',
                'part_no' => 'PN-001',
                'product_code' => 'PC-001',
                'barcode' => '1234567890123',
                'model_number' => 'MDL-001',
                'price' => 500,
                'compare_price' => 700,
                'cost_price' => 400,
                'tax_rate' => 5,
                'stock_quantity' => 20,
                'weight' => 0.5,
                'length' => 20,
                'width' => 15,
                'height' => 10,
                'warranty_type' => 'manufacturer',
                'warranty_duration' => '1 year',
                'status' => 'active',
                'is_featured' => true,
            ]
        );
    }
}
