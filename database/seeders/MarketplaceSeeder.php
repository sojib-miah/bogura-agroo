<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Sample shops selling all sorts of things. Every shop logs in with the password 123456. */
class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Samsung', 'Walton', 'Xiaomi', 'Apple', 'HP', 'Aarong', 'Bata', 'PRAN'] as $name) {
            Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $tree = [
            ['Electronics', 'cpu', ['Mobile phones', 'Laptops', 'Accessories']],
            ['Fashion', 'shirt', ['Women', 'Men', 'Shoes']],
            ['Grocery', 'basket', ['Rice and dal', 'Spices', 'Sweets and doi']],
            ['Farm and seeds', 'sprout', ['Seeds', 'Fertiliser', 'Tools for the field']],
            ['Home and kitchen', 'lamp', ['Cookware', 'Furniture']],
            ['Handicraft', 'palette', []],
            ['Beauty', 'sparkles', []],
            ['Books', 'book', []],
            ['Hardware', 'hammer', []],
            ['Baby and toys', 'baby', []],
            ['Vehicles and parts', 'bike', []],
            ['Services', 'wrench', []],
        ];
        $cats = [];
        foreach ($tree as $i => [$name, $icon, $children]) {
            $root = Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'sort_order' => $i]);
            $cats[$name] = $root->id;
            foreach ($children as $child) {
                $cats[$child] = Category::firstOrCreate(['slug' => Str::slug($child)], ['name' => $child, 'icon' => $icon, 'parent_id' => $root->id])->id;
            }
        }

        // [email, owner, shop, division, district, about, products]
        // product: [name, category, brand, price, compare, stock, unit, summary, extra]
        $shops = [
            ['vendor@gmail.com', 'Demo Vendor', 'Demo Store', 'Rajshahi', 'Bogura', 'Phones, laptops and everything that plugs in.', [
                ['Walton 43" Smart TV', 'Electronics', 'walton', 32500, 36900, 8, 'pcs', 'Full HD panel with built-in Wi-Fi and voice remote.', ['warranty_type' => 'Manufacturer', 'warranty_duration' => '2 years', 'is_featured' => true, 'specs' => [['name' => 'Screen', 'value' => '43 inch'], ['name' => 'Resolution', 'value' => 'Full HD']]]],
                ['Redmi phone, 8/256 GB', 'Mobile phones', 'xiaomi', 21999, 24500, 15, 'pcs', 'Two-day battery and a 108 MP camera.', ['is_featured' => true, 'specs' => [['name' => 'Screen', 'value' => '6.7 inch'], ['name' => 'Memory', 'value' => '8 GB'], ['name' => 'Storage', 'value' => '256 GB'], ['name' => 'Battery', 'value' => '5000 mAh']], 'variants' => [['Midnight black', null, 6], ['Ocean blue', null, 5], ['Mint green', 22499, 4]]]],
                ['HP 15 laptop, Core i5', 'Laptops', 'hp', 68500, null, 4, 'pcs', '16 GB memory and 512 GB SSD.', ['warranty_type' => 'Manufacturer', 'warranty_duration' => '1 year', 'specs' => [['name' => 'Screen', 'value' => '15.6 inch'], ['name' => 'Memory', 'value' => '16 GB'], ['name' => 'Storage', 'value' => '512 GB'], ['name' => 'Processor', 'value' => 'Core i5']]]],
                ['65 W fast charger', 'Accessories', null, 1250, 1600, 60, 'pcs', 'Charges a phone and a laptop from one plug.', ['free_shipping' => true]],
            ]],
            ['doi@example.com', 'Rafiqul Islam', 'Mahasthan Doi Ghar', 'Rajshahi', 'Bogura', 'Clay-pot doi made fresh every morning in Bogura.', [
                ['Bogura special doi, 1 kg clay pot', 'Sweets and doi', null, 280, null, 40, 'pcs', 'Slow-set sweet yoghurt in the pot it was made in.', ['is_featured' => true, 'is_best_seller' => true]],
                ['Shahi kheer, 500 g', 'Sweets and doi', null, 220, 260, 25, 'pack', 'Thick reduced milk with cardamom.', []],
                ['Mahasthan kotkoti, 1 kg', 'Sweets and doi', null, 180, null, 70, 'kg', 'The crunchy jaggery sweet from Mahasthangarh.', ['is_featured' => true]],
            ]],
            ['krishi@example.com', 'Shirin Akter', 'Korotoa Krishi Bitan', 'Rajshahi', 'Bogura', 'Seeds, fertiliser and field tools from the banks of the Korotoa.', [
                ['Bogura red chilli, sun-dried', 'Spices', null, 420, 480, 90, 'kg', 'Deep red, properly hot, from the Sariakandi chars.', ['is_featured' => true]],
                ['Katarivog rice, 25 kg', 'Rice and dal', null, 2350, null, 30, 'bag', 'Aromatic long grain, aged six months.', ['shipping_cost' => 180]],
                ['Hybrid tomato seeds', 'Seeds', null, 150, 190, 200, 'pack', '10 g pack, about 3,000 seeds.', ['free_shipping' => true]],
                ['Vermicompost, 10 kg', 'Fertiliser', null, 260, null, 3, 'bag', 'Worm compost for vegetables and roof gardens.', []],
            ]],
            ['tant@example.com', 'Nasima Begum', 'Tangail Taant House', 'Dhaka', 'Tangail', 'Handloom saris straight from the weavers of Pathrail.', [
                ['Tangail cotton jamdani sari', 'Women', null, 3850, 4500, 12, 'pcs', 'Handwoven, with a matching blouse piece.', ['is_featured' => true, 'is_returnable' => true, 'return_days' => 7, 'variants' => [['Marigold', null, 4], ['Bottle green', null, 5], ['Rani pink', 4100, 3]]]],
                ['Cotton panjabi', 'Men', 'aarong', 1650, 2100, 34, 'pcs', 'Breathable cotton with fine placket embroidery.', ['is_returnable' => true, 'return_days' => 7, 'variants' => [['Size 40', null, 10], ['Size 42', null, 14], ['Size 44', null, 10]]]],
                ['Leather sandal', 'Shoes', 'bata', 1290, null, 22, 'pair', 'Soft footbed, stitched sole.', []],
            ]],
            ['ghor@example.com', 'Tanvir Hasan', 'Ghorer Haat', 'Dhaka', 'Dhaka', 'Useful things for the kitchen, the wall and the reading corner.', [
                ['Non-stick kadai, 28 cm', 'Cookware', null, 1480, 1850, 27, 'pcs', 'Five-layer coating, works on gas and induction.', ['is_featured' => true]],
                ['Nakshi kantha throw', 'Handicraft', null, 2900, null, 6, 'pcs', 'Hand-stitched in Jashore over three weeks.', ['is_featured' => true]],
                ['Rickshaw-art tin tray', 'Handicraft', null, 750, 900, 18, 'pcs', 'Painted by a rickshaw artist, no two the same.', []],
                ['Bangla short stories, boxed set', 'Books', null, 980, 1200, 40, 'set', 'Five hardbacks in a slipcase.', ['free_shipping' => true]],
            ]],
            ['hardware@example.com', 'Jahangir Alam', 'Chattala Hardware', 'Chattogram', 'Chattogram', 'Tools, fittings and spare parts, with advice included.', [
                ['Cordless drill, 21 V', 'Hardware', null, 4200, 4990, 11, 'set', 'Two batteries and 24 bits in a hard case.', ['warranty_type' => 'Seller', 'warranty_duration' => '6 months']],
                ['Motorbike chain set', 'Vehicles and parts', null, 1850, null, 16, 'set', 'Chain with both sprockets for 125 to 150 cc.', []],
                ['AC servicing at home', 'Services', null, 900, 1200, 0, 'service', 'Full wash and gas check inside Chattogram city.', ['manage_stock' => false, 'free_shipping' => true]],
            ]],
        ];

        foreach ($shops as [$email, $owner, $shopName, $division, $district, $about, $products]) {
            $user = User::firstOrCreate(['email' => $email], ['name' => $owner, 'password' => '123456']);
            $user->assignRole('vendor');
            $shop = $user->vendor()->firstOrCreate([], [
                'shop_name' => $shopName, 'slug' => Str::slug($shopName), 'description' => $about, 'status' => 'approved',
                'division' => $division, 'district' => $district, 'address' => 'Main road', 'is_verified' => true,
            ]);

            foreach ($products as [$name, $category, $brand, $price, $compare, $stock, $unit, $summary, $extra]) {
                $variants = $extra['variants'] ?? [];
                unset($extra['variants']);
                $product = Product::firstOrCreate(['slug' => Str::slug($name)], [
                    'vendor_id' => $shop->id, 'category_id' => $cats[$category], 'brand_id' => $brand ? Brand::where('slug', $brand)->value('id') : null,
                    'name' => $name, 'price' => $price, 'compare_price' => $compare, 'stock_quantity' => $stock, 'unit' => $unit,
                    'short_description' => $summary, 'status' => 'active', ...$extra,
                ]);
                if (! $product->specs && isset($extra['specs'])) {
                    $product->update(['specs' => $extra['specs']]);
                }
                if ($product->wasRecentlyCreated) {
                    foreach ($variants as [$option, $optionPrice, $optionStock]) {
                        $product->variants()->create(['name' => $option, 'price' => $optionPrice, 'stock_quantity' => $optionStock]);
                    }
                }
            }
        }

        // A sale that is running when you first open the site
        foreach (['redmi-phone-8256-gb' => 20490, 'cordless-drill-21-v' => 3790, 'non-stick-kadai-28-cm' => 1290, '65-w-fast-charger' => 990, 'cotton-panjabi' => 1390, 'shahi-kheer-500-g' => 190] as $slug => $price) {
            Product::where('slug', $slug)->whereNull('special_price')->first()?->update(['special_price' => $price, 'special_price_end' => now()->addDays(5)]);
        }

        if (Banner::doesntExist()) {
            foreach ([
                ['Everything from the haat, at your door', 'Phones, saris, seeds and fresh doi from shops all over Bangladesh.', '/products'],
                ['Flash sale is on', 'Prices go back up when the clock runs out.', '/products?deals=1'],
                ['Sell to the whole country', 'Open a shop free. Pay only when something sells.', '/sell'],
            ] as $i => [$title, $subtitle, $link]) {
                Banner::create(['title' => $title, 'subtitle' => $subtitle, 'link' => $link, 'sort_order' => $i]);
            }
        }

        Coupon::firstOrCreate(['code' => 'HAAT10'], ['type' => 'percent', 'value' => 10, 'min_order' => 1000, 'max_discount' => 300, 'is_public' => true]);
    }
}
