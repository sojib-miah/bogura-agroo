<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Books;
use App\Services\Text;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_register_and_login_with_phone_or_email(): void
    {
        $this->post('/register', ['name' => 'Rina', 'login' => '+880 1712-345678', 'password' => 'secret1', 'password_confirmation' => 'secret1'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout');
        $this->assertDatabaseHas('users', ['phone' => '01712345678', 'email' => null]);
        $this->post('/login', ['login' => '01712 345678', 'password' => 'secret1'])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout');

        $this->post('/register', ['name' => 'X', 'login' => '01712345678', 'password' => 'secret1', 'password_confirmation' => 'secret1'])->assertSessionHasErrors('login');
        $this->post('/register', ['name' => 'X', 'login' => '12345', 'password' => 'secret1', 'password_confirmation' => 'secret1'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '01712345678', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'ADMIN@gmail.com', 'password' => '123456'])->assertRedirect('/admin');
    }

    public function test_company_registers_waits_for_approval_then_sells(): void
    {
        $this->post('/register', ['name' => 'Co', 'login' => 'co@test.com', 'password' => 'secret1', 'password_confirmation' => 'secret1', 'as_vendor' => true, 'shop_name' => 'নতুন দোকান', 'division' => 'Dhaka', 'district' => 'Dhaka'])->assertRedirect('/seller');
        $shop = Vendor::first();
        $this->assertSame('pending', $shop->status);
        $product = $this->product($shop);

        $this->get("/product/{$product->slug}")->assertNotFound();
        $this->actingAs($this->admin())->post("/admin/vendors/{$shop->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->get("/product/{$product->slug}")->assertOk();
    }

    public function test_only_staff_reach_the_admin_and_only_sellers_the_shop_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        foreach (['user', 'vendor'] as $role) {
            $this->actingAs($this->person($role))->get('/admin')->assertForbidden();
            $this->get('/admin/users')->assertForbidden();
        }
        $this->actingAs($this->person())->get('/seller')->assertRedirect('/sell');
    }

    public function test_a_sub_admin_cannot_change_money_or_promote_anyone(): void
    {
        $shop = $this->shop();
        $this->actingAs(User::where('email', 'subadmin@gmail.com')->first());
        $this->get('/admin/vendors')->assertOk();
        $this->post("/admin/vendors/{$shop->id}/commission", ['commission_rate' => 1])->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();

        Role::findByName('sub_admin')->givePermissionTo(['create users', 'edit users']);
        $this->post('/admin/users', ['name' => 'Evil', 'email' => 'e@test.com', 'password' => '123456', 'role' => 'admin'])->assertForbidden();
        $this->post('/admin/users/'.$this->admin()->id, ['name' => 'Evil', 'email' => 'admin@gmail.com', 'password' => 'hacked1', 'role' => 'user'])->assertForbidden();
        $this->actingAs($this->admin())->post('/admin/users', ['name' => 'Evil', 'email' => 'e@test.com', 'password' => '123456', 'role' => 'sup_admin'])->assertForbidden();
    }

    public function test_shops_cannot_touch_each_other(): void
    {
        [$a, $b] = [$this->shop(), $this->shop()];
        $product = $this->product($b);
        $order = $this->buy($this->person(), [[$product, 1]], 1060)->orders->first();

        $this->actingAs($a->user);
        $this->get("/seller/products/{$product->id}/edit")->assertNotFound();
        $this->delete("/seller/products/{$product->id}")->assertNotFound();
        $this->get("/seller/orders/{$order->id}")->assertNotFound();
        $this->post("/seller/orders/{$order->id}/status", ['status' => 'processing'])->assertNotFound();
        $this->get("/invoice/{$order->id}")->assertNotFound();
        $this->get("/account/orders/{$order->id}")->assertNotFound();
    }

    public function test_seller_adds_a_product_and_cannot_feature_or_approve_it(): void
    {
        Storage::fake('public');
        $this->settings(['product_auto_approve' => false]);
        $shop = $this->shop();
        $category = $this->product($shop)->category_id;

        $this->actingAs($shop->user)->post('/seller/products', [
            'name' => 'Sari', 'category_id' => $category, 'unit' => 'pcs', 'price' => 900, 'status' => 'active', 'is_approved' => true, 'is_featured' => true,
            'description' => '<script>alert(1)</script>**Soft**', 'images' => [UploadedFile::fake()->image('a.jpg', 2400, 1800)],
            'variants' => [['name' => 'Red', 'stock_quantity' => 3], ['name' => 'Blue', 'stock_quantity' => 4]], 'specs' => [['name' => 'Fabric', 'value' => 'Cotton']],
        ])->assertSessionHasNoErrors();

        $p = Product::where('name', 'Sari')->first();
        $this->assertSame([false, false, 7], [$p->is_approved, (bool) $p->is_featured, $p->stock_quantity]);
        $this->assertStringEndsWith('.webp', $p->thumbnail);
        $this->assertSame(1000, getimagesizefromstring(Storage::disk('public')->get($p->thumbnail))[0]);
        $this->assertStringNotContainsString('<script', Text::html($p->description));
    }

    public function test_customers_never_see_cost_or_commission(): void
    {
        $shop = $this->shop(['nid_number' => 'NID-SECRET', 'payout_account' => 'PAY-SECRET']);
        $product = $this->product($shop, ['cost_price' => 123.45]);
        $order = $this->buy($user = $this->person(), [[$product, 1]], 1060)->orders->first();

        foreach (['/', '/products', "/product/{$product->slug}", "/shop/{$shop->slug}", '/account/orders', "/account/orders/{$order->id}", "/invoice/{$order->id}"] as $url) {
            $body = $this->actingAs($user)->get($url)->assertOk()->getContent();
            foreach (['123.45', 'SECRET', 'commission_amount', 'commission_rate', 'vendor_earning'] as $secret) {
                $this->assertStringNotContainsString($secret, $body, "$url leaks $secret");
            }
        }
    }

    public function test_blocked_accounts_are_signed_out(): void
    {
        $user = $this->person('user', ['is_active' => false]);
        $this->actingAs($user)->get('/account/orders')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_review_needs_a_delivered_order_and_updates_the_average(): void
    {
        $shop = $this->shop();
        $product = $this->product($shop);
        $order = $this->buy($user = $this->person(), [[$product, 1]], 1060)->orders->first();
        $item = $order->items->first();

        $this->actingAs($user)->post("/account/items/{$item->id}/review", ['rating' => 4])->assertNotFound();
        $order->update(['status' => 'completed', 'completed_at' => now()]);
        $this->post("/account/items/{$item->id}/review", ['rating' => 4])->assertSessionHasNoErrors();
        $this->assertSame([4.0, 1], [$product->fresh()->rating, $product->fresh()->reviews_count]);
        $this->actingAs($this->person())->post("/account/items/{$item->id}/review", ['rating' => 1])->assertNotFound();
    }

    public function test_every_page_loads(): void
    {
        $this->settings(['page_about' => '# Hi']);
        $shop = $this->shop();
        $product = $this->product($shop, ['special_price' => 900]);
        $order = $this->buy($user = $this->person(), [[$product, 1]], 960)->orders->first();
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        $user->wishlist()->attach($product->id);
        $sale = Books::bill($shop, 'sale', ['items' => [['name' => 'Repair', 'quantity' => 1, 'price' => 50]], 'date' => today()->toDateString(), 'new_party' => ['name' => 'Rina']]);
        $this->assertSame($sale->id, $sale->party_id);

        $fill = ['{product}' => $product->id, '{order}' => $order->id, '{slug}' => $product->slug, '{page}' => 'about', '{token}' => 'x', '{shop?}' => '', '{user?}' => '', '{guide?}' => '', '{kind}' => 'sales', '{people}' => 'customers', '{id}' => $sale->id];
        $skip = ['up', 'storage/{path}', 'sitemap.xml', 'manifest.webmanifest', 'suggest', 'areas', 'lang/{lang}', 'seller/items', 'seller/people'];
        $people = ['admin' => $this->admin(), 'seller' => $shop->user];

        foreach (Route::getRoutes()->getRoutesByMethod()['GET'] as $route) {
            $uri = $route->uri();
            if (in_array($uri, $skip, true) || str_starts_with($uri, '_') || $route->getActionName() === '\Illuminate\Routing\RedirectController') {
                continue;
            }
            $url = '/'.ltrim(strtr($uri === 'shop/{slug}' ? "shop/{$shop->slug}" : $uri, $fill), '/');
            $guest = in_array('guest', $route->gatherMiddleware(), true);
            $guest ? auth()->logout() : $this->actingAs($people[explode('/', $uri)[0]] ?? $user);
            $this->get($url)->assertOk()->assertInertia(fn (Page $page) => $page->has('site'));
        }

        $this->get('/products?q=product&category=general&min=100&max=950&sort=price&deals=1&stock=1')->assertInertia(fn (Page $p) => $p->has('products.data', 1));
        $this->get('/suggest?q=prod')->assertJsonCount(1);
        $this->get('/sitemap.xml')->assertOk()->assertSee($product->slug);
        $this->actingAs($this->admin())->get('/admin/report?csv=1')->assertOk();
        $this->get('/nope')->assertNotFound();
    }
}
