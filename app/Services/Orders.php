<?php

namespace App\Services;

use App\Models\Checkout;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\Notice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Everything that happens to an order: placing it, moving it along, and settling the seller's wallet. */
class Orders
{
    /** Which status may follow which. */
    public const NEXT = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['completed', 'cancelled'],
        'completed' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    public static function place(User $user, array $data): Checkout
    {
        $checkout = DB::transaction(function () use ($user, $data) {
            $lines = Cart::lines(lock: true);

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
            }

            foreach ($lines as $line) {
                if ($line->available !== null && $line->quantity > $line->available) {
                    throw ValidationException::withMessages(['cart' => $line->available > 0
                        ? __('Only :n left of :product. Update your cart to continue.', ['n' => Text::num($line->available), 'product' => $line->product->name])
                        : __(':product just sold out. Remove it to continue.', ['product' => $line->product->name])]);
                }
            }

            $code = session('coupon');
            if ($code) {
                Coupon::where('code', $code)->lockForUpdate()->first();
            }
            $quote = Cart::quote($lines, $data['district'], $code, $user);

            if ($quote['coupon_error']) {
                session()->forget('coupon');
                throw ValidationException::withMessages(['cart' => $quote['coupon_error'].' '.__('It was removed; check the new total.')]);
            }

            // The customer agreed to a total. If a price moved since, show the new one instead of charging it.
            if (abs($quote['total'] - (float) $data['expected_total']) >= 0.01) {
                throw ValidationException::withMessages(['cart' => __('Prices changed while you were checking out. Check the new total and place the order again.')]);
            }

            $prepaid = $data['payment_method'] !== 'cod';

            $checkout = Checkout::create([
                ...collect($data)->only(['name', 'phone', 'division', 'district', 'upozilla', 'address', 'note', 'payment_method', 'payment_sender', 'payment_trx']),
                'user_id' => $user->id,
                'number' => static::number('C'),
                'payment_status' => $prepaid ? 'pending' : 'unpaid',
                'coupon_id' => $quote['coupon']?->id,
                'coupon_code' => $quote['coupon']?->code,
                'discount' => $quote['discount'],
                'total' => $quote['total'],
            ]);

            $quote['coupon']?->increment('used_count');

            foreach ($quote['groups'] as $group) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'vendor_id' => $group['vendor']->id,
                    'checkout_id' => $checkout->id,
                    'order_number' => static::number('BA'),
                    'subtotal' => $group['subtotal'],
                    'shipping_fee' => $group['shipping'],
                    'tax_amount' => $group['tax'],
                    'seller_discount' => $group['seller_discount'],
                    'platform_discount' => $group['platform_discount'],
                    'total' => $group['total'],
                    'commission_amount' => $group['commission'],
                    'vendor_earning' => $group['vendor_earning'],
                    'cash_collector' => $prepaid ? 'platform' : SiteSetting::get('cod_collector'),
                ]);

                foreach ($group['items'] as $item) {
                    $line = $item['line'];
                    $order->items()->create([
                        'product_id' => $line->product->id,
                        'variant_id' => $line->variant?->id,
                        'product_name' => $line->product->name,
                        'variant_name' => $line->variant?->name,
                        'thumbnail' => $line->product->thumbnail,
                        'quantity' => $line->quantity,
                        'price' => $line->price,
                        'commission_rate' => $item['rate'],
                        'commission_amount' => $item['commission'],
                        'vendor_amount' => $item['vendor_amount'],
                    ]);
                }

                static::moveStock($order, -1);
            }

            return $checkout;
        });

        Cart::clear();

        foreach ($checkout->orders()->with('vendor.user')->get() as $order) {
            $order->vendor->user->notify(new Notice('New order :order', ':amount from :place', "/seller/orders/{$order->id}",
                ['order' => $order->order_number, 'amount' => '৳'.number_format((float) $order->total), 'place' => $checkout->district]));
        }

        return $checkout;
    }

    /** Move an order to a new status, with its stock, wallet and refund consequences. */
    public static function move(Order $order, string $status, array $extra = []): void
    {
        DB::transaction(function () use ($order, $status, $extra) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $checkout = $locked->checkout()->lockForUpdate()->first();

            if (! in_array($status, static::NEXT[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => __('This order was already updated. Reload the page and look at its status.')]);
            }

            if ($checkout?->payment_status === 'pending' && $status !== 'cancelled') {
                throw ValidationException::withMessages(['status' => __('The payment has not been verified yet.')]);
            }

            $locked->fill([...$extra, 'status' => $status]);

            if ($status === 'shipped') {
                $locked->shipped_at = now();
            }

            if ($status === 'completed') {
                $locked->completed_at = now();
                static::credit($locked);
                $locked->items->each(fn ($i) => Product::withTrashed()->whereKey($i->product_id)->increment('sales_count', $i->quantity));
            }

            if (in_array($status, ['cancelled', 'returned'], true)) {
                static::moveStock($locked, 1);
                $paid = $checkout?->payment_status === 'paid' || $status === 'returned';
                $locked->refund_status = $paid ? 'due' : null;
            }

            if ($status === 'returned') {
                $locked->return_status = 'approved';
                $booked = (float) DB::table('vendor_transactions')->where('order_id', $locked->id)->where('type', 'sale')->sum('amount');
                $locked->vendor->transactions()->create(['order_id' => $locked->id, 'type' => 'return', 'amount' => -$booked, 'note' => "Returned {$locked->order_number}"]);
            }

            $locked->save();

            // Cash on delivery counts as paid once something arrived and no parcel is still going out
            if (in_array($status, ['completed', 'cancelled'], true) && $checkout?->payment_method === 'cod'
                && $checkout->orders()->whereIn('status', ['pending', 'processing', 'shipped'])->doesntExist()
                && $checkout->orders()->where('status', 'completed')->exists()) {
                $checkout->update(['payment_status' => 'paid']);
            }
        });

        $order->refresh();
        $words = ['processing' => 'is being packed', 'shipped' => 'is on the way', 'completed' => 'was delivered', 'cancelled' => 'was cancelled', 'returned' => 'was returned'];
        $order->user->notify(new Notice("Order :order {$words[$status]}", $extra['cancel_reason'] ?? $order->vendor->shop_name, "/account/orders/{$order->id}", ['order' => $order->order_number]));
    }

    /** Book the sale in the seller's wallet. */
    private static function credit(Order $order): void
    {
        // When the seller took the cash, only the difference is settled: normally the commission they owe.
        $sellerHolds = $order->cash_collector === 'seller' ? (float) $order->total : 0;

        $order->vendor->transactions()->create([
            'order_id' => $order->id,
            'type' => 'sale',
            'amount' => round((float) $order->vendor_earning - $sellerHolds, 2),
            'note' => $sellerHolds ? "Commission on {$order->order_number}" : "Sale {$order->order_number}",
        ]);
    }

    private static function moveStock(Order $order, int $direction): void
    {
        foreach ($order->items()->get() as $item) {
            $product = Product::withTrashed()->find($item->product_id);

            if (! $product?->manage_stock) {
                continue;
            }

            $change = $direction * $item->quantity;
            if ($item->variant_id) {
                ProductVariant::whereKey($item->variant_id)->increment('stock_quantity', $change);
            }
            $product->increment('stock_quantity', $change);
        }
    }

    private static function number(string $prefix): string
    {
        return $prefix.now()->format('ymd').Str::upper(Str::random(6));
    }

    /** Admin confirms or refuses a bKash, Nagad or Rocket payment. */
    public static function verifyPayment(Checkout $checkout, bool $ok): void
    {
        DB::transaction(function () use ($checkout, $ok) {
            $locked = Checkout::lockForUpdate()->findOrFail($checkout->id);

            if ($locked->payment_status !== 'pending') {
                throw ValidationException::withMessages(['status' => __('This payment was already checked.')]);
            }

            $locked->update(['payment_status' => $ok ? 'paid' : 'failed']);

            // Orders cancelled while the money was being checked still need it sent back
            if ($ok) {
                $locked->orders()->where('status', 'cancelled')->update(['refund_status' => 'due']);
            }
        });

        if (! $ok) {
            foreach ($checkout->orders()->where('status', 'pending')->get() as $order) {
                static::move($order, 'cancelled', ['cancel_reason' => 'The payment could not be verified']);
            }
        } else {
            $checkout->user->notify(new Notice('Payment received', ':amount for :order', '/account/orders', ['amount' => '৳'.number_format($checkout->total), 'order' => $checkout->number]));
        }
    }
}
