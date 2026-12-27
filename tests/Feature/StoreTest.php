<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Message;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class StoreTest extends TestCase
{
    public function test_followers_hear_about_a_product_once(): void
    {
        $shop = $this->shop();
        $fan = $this->person();
        $this->actingAs($fan)->post("/shops/{$shop->id}/follow")->assertSessionHasNoErrors();
        $this->get('/account/following')->assertInertia(fn (Page $p) => $p->has('shops', 1));

        $product = $this->product($shop, ['status' => 'draft']);
        $this->assertSame(0, $fan->notifications()->count());
        $product->update(['status' => 'active']);
        $product->update(['status' => 'inactive']);
        $product->update(['status' => 'active']);
        $this->assertSame(1, $fan->notifications()->count());

        $this->post("/shops/{$shop->id}/follow");
        $this->product($shop);
        $this->assertSame(1, $fan->notifications()->count());
    }

    public function test_price_drop_and_restock_messages(): void
    {
        $product = $this->product($this->shop(), ['stock_quantity' => 0]);
        $this->actingAs($user = $this->person())->post("/wishlist/{$product->id}");
        $this->post("/products/{$product->id}/alert");
        $this->get("/product/{$product->slug}")->assertInertia(fn (Page $p) => $p->where('waiting', true));

        $product->update(['price' => 1200]);
        $this->assertSame(0, $user->notifications()->count());
        $product->update(['special_price' => 900]);
        $product->update(['special_price' => 800]); // the same day, so no second message
        $this->assertSame(1, $user->notifications()->count());

        $product->increment('stock_quantity', 3);
        $this->assertSame(2, $user->notifications()->count());
        $this->assertDatabaseCount('stock_alerts', 0);
    }

    public function test_messages_stay_between_the_customer_and_the_shop(): void
    {
        $shop = $this->shop();
        $other = $this->shop();
        $customer = $this->person();
        $product = $this->product($shop);

        $this->actingAs($shop->user)->get("/seller/messages/{$customer->id}")->assertNotFound();
        $this->post("/seller/messages/{$customer->id}", ['body' => 'Buy this'])->assertNotFound();

        $this->actingAs($customer)->post("/account/messages/{$shop->slug}", ['body' => 'Is it red?', 'product_id' => $product->id])->assertSessionHasNoErrors();
        $this->post("/account/messages/{$shop->slug}", ['body' => 'Hello?']);
        $this->assertSame(1, $shop->user->notifications()->count());

        $this->actingAs($shop->user)->get("/seller/messages/{$customer->id}")->assertInertia(fn (Page $p) => $p->has('messages', 2)->where('messages.0.product.id', $product->id)->where('messages.0.mine', false));
        $this->assertSame(0, Message::whereNull('read_at')->count());
        $this->post("/seller/messages/{$customer->id}", ['body' => 'Yes']);
        $this->actingAs($customer)->get('/account/messages')->assertInertia(fn (Page $p) => $p->has('threads', 1)->where('threads.0.unread', 1));

        $this->actingAs($other->user)->get("/seller/messages/{$customer->id}")->assertNotFound();
        $this->actingAs($shop->user)->get("/account/messages/{$shop->slug}")->assertNotFound();
    }

    public function test_only_public_working_vouchers_are_shown(): void
    {
        $shop = $this->shop();
        $product = $this->product($shop);
        foreach (['SECRET' => [], 'SHOWN' => ['is_public' => true], 'OLD' => ['is_public' => true, 'ends_at' => now()->subDay()], 'USED' => ['is_public' => true, 'usage_limit' => 1, 'used_count' => 1], 'OTHER' => ['is_public' => true, 'vendor_id' => $this->shop()->id]] as $code => $with) {
            Coupon::create(['code' => $code, 'type' => 'fixed', 'value' => 50, 'vendor_id' => $shop->id, ...$with]);
        }

        $this->get("/product/{$product->slug}")->assertInertia(fn (Page $p) => $p->has('coupons', 1)->where('coupons.0.code', 'SHOWN'));
        $this->get("/shop/{$shop->slug}")->assertInertia(fn (Page $p) => $p->has('coupons', 1));
        $this->get('/')->assertInertia(fn (Page $p) => $p->has('coupons', 0));
    }

    public function test_details_become_filters_and_flash_sale_ends(): void
    {
        $shop = $this->shop();
        $spec = fn ($memory) => ['specs' => [['name' => 'Memory', 'value' => $memory], ['name' => 'Maker', 'value' => 'Same']]];
        $small = $this->product($shop, $spec('8 GB'));
        $this->product($shop, $spec('16 GB'));
        $this->product($shop, ['special_price' => 500, 'special_price_end' => now()->addHour()]);
        $this->product($shop, ['special_price' => 500, 'special_price_end' => now()->subHour()]);

        $this->get('/products?category=general&spec[Memory]=8 GB')->assertInertia(fn (Page $p) => $p
            ->where('facets', ['Memory' => ['8 GB', '16 GB']])->has('products.data', 1)->where('products.data.0.id', $small->id));
        $this->get('/products?category=general&spec[Memory]=1 GB')->assertInertia(fn (Page $p) => $p->has('products.data', 0));
        $this->get('/')->assertInertia(fn (Page $p) => $p->has('flash', 1)->has('flashEnds'));
    }

    public function test_compare_and_viewed(): void
    {
        $shop = $this->shop();
        [$a, $b] = [$this->product($shop, ['cost_price' => 777]), $this->product($shop)];

        $this->get("/compare?ids={$b->id},{$a->id},999,x")->assertInertia(fn (Page $p) => $p->has('products', 2)->where('products.0.id', $b->id))->assertDontSee('777');
        $this->get("/product/{$a->slug}")->assertInertia(fn (Page $p) => $p->has('viewed', 0));
        $this->get("/product/{$b->slug}")->assertInertia(fn (Page $p) => $p->has('viewed', 1)->where('viewed.0.id', $a->id));
        $this->get('/manifest.webmanifest')->assertOk()->assertJson(['start_url' => '/']);
    }
}
