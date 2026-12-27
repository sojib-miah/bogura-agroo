<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Services\Orders;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    private function finish(Order $order): void
    {
        foreach (['processing', 'shipped', 'completed'] as $status) {
            Orders::move($order->refresh(), $status);
        }
    }

    public function test_commission_uses_shop_then_category_then_parent_then_global_rate(): void
    {
        $parent = Category::create(['name' => 'P', 'slug' => 'p', 'commission_rate' => 7]);
        $child = Category::create(['name' => 'C', 'slug' => 'c', 'parent_id' => $parent->id]);
        $shop = $this->shop();

        $this->assertSame(10.0, $shop->commissionRateFor($this->product($shop)));
        $product = $this->product($shop, ['category_id' => $child->id]);
        $this->assertSame(7.0, $shop->commissionRateFor($product));
        $child->update(['commission_rate' => 4]);
        $this->assertSame(4.0, $shop->commissionRateFor($product->fresh()));
        $shop->update(['commission_rate' => 0]);
        $this->assertSame(0.0, $shop->fresh()->commissionRateFor($product->fresh()));
    }

    public function test_one_checkout_splits_into_one_order_per_shop_and_pays_each_seller(): void
    {
        [$a, $b] = [$this->shop(['commission_rate' => 10]), $this->shop(['commission_rate' => 5, 'district' => 'Dhaka'])];
        [$pa, $pb] = [$this->product($a), $this->product($b, ['price' => 500])];

        // Same district costs 60, another district 120
        $checkout = $this->buy($this->person(), [[$pa, 2], [$pb, 1]], 2000 + 60 + 500 + 120);

        [$oa, $ob] = [$checkout->orders()->where('vendor_id', $a->id)->first(), $checkout->orders()->where('vendor_id', $b->id)->first()];
        $this->assertEquals([200, 1860], [$oa->commission_amount, $oa->vendor_earning]);
        $this->assertEquals([25, 595], [$ob->commission_amount, $ob->vendor_earning]);
        $this->assertSame(8, $pa->fresh()->stock_quantity);
        $this->assertSame(0.0, $a->balance());

        $this->finish($oa);
        $this->assertSame(1860.0, $a->balance());
        $this->assertSame('unpaid', $checkout->fresh()->payment_status);
        $this->finish($ob);
        $this->assertSame(595.0, $b->balance());
        $this->assertSame('paid', $checkout->fresh()->payment_status);
    }

    public function test_seller_who_collects_the_cash_owes_the_commission(): void
    {
        $this->settings(['cod_collector' => 'seller']);
        $shop = $this->shop();
        $this->finish($this->buy($this->person(), [[$this->product($shop), 1]], 1060)->orders->first());
        $this->assertSame(-100.0, $shop->balance());
    }

    public function test_changing_the_rate_later_does_not_touch_old_orders(): void
    {
        $shop = $this->shop();
        $order = $this->buy($this->person(), [[$this->product($shop), 1]], 1060)->orders->first();
        $shop->update(['commission_rate' => 50]);
        $this->finish($order);
        $this->assertSame(960.0, $shop->balance());
    }

    public function test_seller_coupon_lowers_commission_and_platform_coupon_does_not_cost_the_seller(): void
    {
        $shop = $this->shop();
        $product = $this->product($shop);
        Coupon::create(['code' => 'SHOP', 'vendor_id' => $shop->id, 'type' => 'fixed', 'value' => 200]);
        Coupon::create(['code' => 'SITE', 'type' => 'percent', 'value' => 10]);

        $o = $this->buy($this->person(), [[$product, 1]], 860, ['coupon' => 'SHOP'])->orders->first();
        $this->assertEquals([80, 780, 860], [$o->commission_amount, $o->vendor_earning, $o->total]);

        $o = $this->buy($this->person(), [[$product, 1]], 960, ['coupon' => 'SITE'])->orders->first();
        $this->assertEquals([100, 960, 960], [$o->commission_amount, $o->vendor_earning, $o->total]);
    }

    public function test_platform_coupon_is_shared_between_shops_to_the_last_paisa(): void
    {
        $items = [];
        foreach ([333.33, 333.33, 333.34] as $price) {
            $items[] = [$this->product($this->shop(), ['price' => $price, 'free_shipping' => true]), 1];
        }
        Coupon::create(['code' => 'ODD', 'type' => 'fixed', 'value' => 100.01]);
        $checkout = $this->buy($this->person(), $items, 899.99, ['coupon' => 'ODD']);
        $this->assertEqualsWithDelta(100.01, $checkout->orders->sum('platform_discount'), 0.001);
        $this->assertEqualsWithDelta(899.99, $checkout->orders->sum('total'), 0.001);
    }

    public function test_coupon_limits(): void
    {
        $user = $this->person();
        $product = $this->product($this->shop());
        Coupon::create(['code' => 'BIG', 'type' => 'fixed', 'value' => 10, 'min_order' => 5000]);
        Coupon::create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 10]);
        Coupon::create(['code' => 'OLD', 'type' => 'fixed', 'value' => 10, 'ends_at' => now()->subDay()]);

        $this->buy($user, [[$product, 1]], 1050, ['coupon' => 'ONCE']);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        foreach (['BIG', 'ONCE', 'OLD', 'NOPE'] as $code) {
            $this->post('/cart/coupon', ['code' => $code])->assertSessionHasErrors('code');
        }
    }

    public function test_tax_and_special_price(): void
    {
        $shop = $this->shop();
        $product = $this->product($shop, ['special_price' => 800, 'tax_rate' => 5, 'free_shipping' => true]);
        $o = $this->buy($this->person(), [[$product, 1]], 840)->orders->first();
        $this->assertEquals([40, 80, 760], [$o->tax_amount, $o->commission_amount, $o->vendor_earning]);
    }

    public function test_cannot_buy_more_than_there_is_or_at_an_old_price(): void
    {
        $product = $this->product($this->shop(), ['stock_quantity' => 2]);
        $this->actingAs($this->person());
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 3])->assertSessionHasErrors('quantity');
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $product->update(['price' => 1500]);
        $this->post('/checkout', [...$this->address(), 'expected_total' => 2060])->assertSessionHasErrors('cart');
        $product->update(['stock_quantity' => 1]);
        $this->post('/checkout', [...$this->address(), 'expected_total' => 3060])->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_return_reverses_the_wallet_and_stock(): void
    {
        $shop = $this->shop();
        $product = $this->product($shop, ['is_returnable' => true, 'return_days' => 7]);
        $user = $this->person();
        $order = $this->buy($user, [[$product, 1]], 1060)->orders->first();
        $this->finish($order);

        $this->actingAs($user)->post("/account/orders/{$order->id}/return", ['reason' => 'Wrong size'])->assertSessionHasNoErrors();
        $this->actingAs($shop->user)->post("/seller/orders/{$order->id}/return", ['accept' => true])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(['returned', 'due'], [$order->status, $order->refund_status]);
        $this->assertSame(0.0, $shop->balance());
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->post("/seller/orders/{$order->id}/return", ['accept' => true])->assertSessionHasErrors();
    }

    public function test_prepaid_orders_wait_for_the_admin(): void
    {
        $this->settings(['pay_bkash' => '01700000000']);
        $shop = $this->shop();
        $product = $this->product($shop);
        $pay = ['payment_method' => 'bkash', 'payment_sender' => '01711111111'];

        $good = $this->buy($this->person(), [[$product, 1]], 1060, [...$pay, 'payment_trx' => 'AAA1']);
        try {
            Orders::move($good->orders->first(), 'processing');
            $this->fail('An unverified payment must block the order.');
        } catch (ValidationException) {
        }
        $this->actingAs($this->admin())->post("/admin/payments/{$good->id}", ['ok' => true])->assertSessionHasNoErrors();
        $this->finish($good->orders->first());
        $this->assertSame(960.0, $shop->balance());

        $bad = $this->buy($this->person(), [[$product, 1]], 1060, [...$pay, 'payment_trx' => 'BBB2']);
        $this->actingAs($this->admin())->post("/admin/payments/{$bad->id}", ['ok' => false])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $bad->orders->first()->fresh()->status);
        $this->assertNull($bad->orders->first()->fresh()->refund_status);
        $this->assertSame(9, $product->fresh()->stock_quantity);

        // The same transaction ID cannot pay twice
        $this->actingAs($this->person())->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);
        $this->post('/checkout', [...$this->address(), ...$pay, 'payment_trx' => 'AAA1', 'expected_total' => 1060])->assertSessionHasErrors('payment_trx');
    }

    public function test_withdrawals(): void
    {
        $shop = $this->shop(['payout_method' => 'bkash', 'payout_account' => '01700000000']);
        $shop->transactions()->create(['type' => 'adjustment', 'amount' => 1000]);
        $this->actingAs($shop->user);

        $this->post('/seller/wallet/withdraw', ['amount' => 100])->assertSessionHasErrors('amount');
        $this->post('/seller/wallet/withdraw', ['amount' => 1000.01])->assertSessionHasErrors('amount');
        $this->post('/seller/wallet/withdraw', ['amount' => 700])->assertSessionHasNoErrors();
        $this->post('/seller/wallet/withdraw', ['amount' => 700])->assertSessionHasErrors('amount');
        $this->assertSame(300.0, $shop->balance());

        $w = $shop->withdrawals()->first();
        $this->actingAs($this->admin())->post("/admin/withdrawals/{$w->id}", ['status' => 'rejected', 'note' => 'Wrong number'])->assertSessionHasNoErrors();
        $this->post("/admin/withdrawals/{$w->id}", ['status' => 'rejected', 'note' => 'Again'])->assertSessionHasErrors();
        $this->assertSame(1000.0, $shop->balance());
    }

    public function test_options_have_their_own_price_and_stock(): void
    {
        $product = $this->product($this->shop(), ['stock_quantity' => 5, 'free_shipping' => true]);
        $small = $product->variants()->create(['name' => 'S', 'stock_quantity' => 2]);
        $large = $product->variants()->create(['name' => 'L', 'price' => 1200, 'stock_quantity' => 3]);
        $this->actingAs($this->person());

        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('variant_id');
        $this->post('/cart', ['product_id' => $product->id, 'variant_id' => $small->id, 'quantity' => 3])->assertSessionHasErrors('quantity');
        $this->post('/cart', ['product_id' => $product->id, 'variant_id' => $large->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post('/checkout', [...$this->address(), 'expected_total' => 2400])->assertSessionHasNoErrors();
        $this->assertSame([1, 2, 3], [$large->fresh()->stock_quantity, $small->fresh()->stock_quantity, $product->fresh()->stock_quantity]);
    }
}
