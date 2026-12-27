<?php

namespace Tests;

use App\Models\Category;
use App\Models\Checkout;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function person(string $role = 'user', array $with = []): User
    {
        $user = User::factory()->create($with);
        $user->assignRole($role);

        return $user;
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@gmail.com')->first();
    }

    protected function shop(array $with = []): Vendor
    {
        $n = Vendor::count() + 1;

        return Vendor::create(['user_id' => $this->person('vendor')->id, 'shop_name' => "Shop $n", 'slug' => "shop-$n", 'status' => 'approved', 'division' => 'Rajshahi', 'district' => 'Bogura', ...$with]);
    }

    protected function product(Vendor $shop, array $with = []): Product
    {
        $n = Product::withTrashed()->count() + 1;
        $category = $with['category_id'] ?? Category::firstOrCreate(['slug' => 'general'], ['name' => 'General'])->id;

        return Product::create(['vendor_id' => $shop->id, 'category_id' => $category, 'name' => "Product $n", 'slug' => "product-$n", 'price' => 1000, 'stock_quantity' => 10, 'status' => 'active', ...$with])->refresh();
    }

    protected function settings(array $data): void
    {
        $site = SiteSetting::firstOrNew();
        $site->data = [...($site->data ?? []), ...$data];
        $site->save();
    }

    /** Buy [[product, quantity], ...] as $user and return the checkout. */
    protected function buy(User $user, array $items, float $total, array $with = []): Checkout
    {
        $this->actingAs($user);
        foreach ($items as [$product, $quantity]) {
            $this->post('/cart', ['product_id' => $product->id, 'quantity' => $quantity])->assertSessionHasNoErrors();
        }
        if ($code = $with['coupon'] ?? null) {
            $this->post('/cart/coupon', ['code' => $code])->assertSessionHasNoErrors();
        }
        $this->post('/checkout', [...$this->address(), 'expected_total' => $total, ...$with])->assertSessionHasNoErrors();

        return Checkout::latest('id')->first();
    }

    protected function address(): array
    {
        return ['name' => 'Karim', 'phone' => '01712345678', 'division' => 'Rajshahi', 'district' => 'Bogura', 'address' => 'Shatmatha', 'payment_method' => 'cod'];
    }
}
