<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Collection;

/** Session cart, shaped as ["productId-variantId" => quantity] (variantId is 0 without options). */
class Cart
{
    public static function items(): array
    {
        return session('cart', []);
    }

    public static function count(): int
    {
        return count(static::items());
    }

    public static function key(int $productId, ?int $variantId): string
    {
        return $productId.'-'.($variantId ?: 0);
    }

    public static function set(string $key, int $quantity): void
    {
        $items = static::items();

        if ($quantity > 0) {
            $items[$key] = min($quantity, 999);
        } else {
            unset($items[$key]);
        }

        session(['cart' => $items]);
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'coupon']);
    }

    /** How many units can be bought; null means no limit. */
    public static function available(Product $product, $variant): ?int
    {
        if (! $product->in_stock) {
            return 0;
        }

        if (! $product->manage_stock || $product->backorders) {
            return null;
        }

        return max(0, $variant ? $variant->stock_quantity : $product->stock_quantity);
    }

    /** Cart rows with live products. Items that can no longer be bought are dropped from the session. */
    public static function lines(bool $lock = false): Collection
    {
        $items = static::items();
        $ids = array_unique(array_map(fn ($key) => (int) $key, array_keys($items)));
        sort($ids); // a fixed lock order avoids deadlocks between two checkouts

        $products = Product::visible()->with(['vendor', 'category.parent'])
            ->with(['variants' => fn ($q) => $lock ? $q->lockForUpdate() : $q])
            ->whereIn('id', $ids)->orderBy('id')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get()->keyBy('id');

        $lines = collect();

        foreach ($items as $key => $quantity) {
            [$productId, $variantId] = array_map('intval', explode('-', $key));
            $product = $products->get($productId);
            $variant = $variantId ? $product?->variants->firstWhere('id', $variantId) : null;

            if (! $product || ($variantId && ! $variant) || (! $variantId && $product->variants->isNotEmpty())) {
                static::set($key, 0);

                continue;
            }

            $price = (float) ($variant?->price ?: $product->effective_price);
            $lines->push((object) [
                'key' => $key,
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'price' => $price,
                'total' => round($price * $quantity, 2),
                'available' => static::available($product, $variant),
            ]);
        }

        return $lines;
    }

    /**
     * Price the whole cart, one group per shop. This is the only place money is worked out,
     * so the cart, the checkout page and the saved order always agree.
     */
    public static function quote(Collection $lines, ?string $district = null, ?string $code = null, ?User $user = null): array
    {
        $groups = $lines->groupBy(fn ($l) => $l->product->vendor_id);
        $subtotal = round($lines->sum('total'), 2);

        $coupon = $code ? Coupon::where('code', mb_strtoupper(trim($code)))->first() : null;
        $couponError = $code && ! $coupon ? __('No coupon with this code.') : null;
        $discount = 0.0;

        if ($coupon) {
            $base = $coupon->vendor_id ? round($groups->get($coupon->vendor_id, collect())->sum('total'), 2) : $subtotal;
            $couponError = $coupon->problem($user, $base);
            $discount = $couponError ? 0.0 : $coupon->discountFor($base);
        }

        $platformLeft = $coupon && ! $coupon->vendor_id ? $discount : 0.0;
        $lastVendor = $groups->keys()->last();
        $result = [];

        foreach ($groups as $vendorId => $rows) {
            $vendor = $rows->first()->product->vendor;
            $groupSubtotal = round($rows->sum('total'), 2);
            $sellerDiscount = $coupon?->vendor_id === $vendorId ? $discount : 0.0;

            $platformDiscount = 0.0;
            if ($platformLeft > 0) {
                $platformDiscount = $vendorId === $lastVendor
                    ? $platformLeft
                    : min($platformLeft, round($discount * $groupSubtotal / $subtotal, 2));
                $platformLeft = round($platformLeft - $platformDiscount, 2);
            }

            $commission = $tax = 0.0;
            $sellerLeft = $sellerDiscount;
            $items = [];

            foreach ($rows->values() as $i => $line) {
                $share = $i === $rows->count() - 1
                    ? $sellerLeft
                    : min($sellerLeft, $groupSubtotal > 0 ? round($sellerDiscount * $line->total / $groupSubtotal, 2) : 0);
                $sellerLeft = round($sellerLeft - $share, 2);

                $net = round($line->total - $share, 2);
                $rate = $vendor->commissionRateFor($line->product);
                $lineCommission = round($net * $rate / 100, 2);
                $commission += $lineCommission;
                $tax += $line->product->tax_included ? 0 : round($net * (float) $line->product->tax_rate / 100, 2);

                $items[] = ['line' => $line, 'rate' => $rate, 'commission' => $lineCommission, 'vendor_amount' => round($net - $lineCommission, 2)];
            }

            $shipping = static::shipping($rows, $vendor->district, $district);
            $total = round($groupSubtotal - $sellerDiscount - $platformDiscount + $shipping + $tax, 2);

            $result[] = [
                'vendor' => $vendor,
                'items' => $items,
                'subtotal' => $groupSubtotal,
                'seller_discount' => $sellerDiscount,
                'platform_discount' => $platformDiscount,
                'shipping' => $shipping,
                'tax' => round($tax, 2),
                'total' => $total,
                'commission' => round($commission, 2),
                // The platform pays for its own coupons, so they never reduce what the seller earns
                'vendor_earning' => round($total + $platformDiscount - $commission, 2),
            ];
        }

        return [
            'groups' => $result,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => round(array_sum(array_column($result, 'shipping')), 2),
            'tax' => round(array_sum(array_column($result, 'tax')), 2),
            'total' => round(array_sum(array_column($result, 'total')), 2),
            'coupon' => $couponError ? null : $coupon,
            'coupon_error' => $couponError,
        ];
    }

    /** One parcel per shop: the dearest item sets the fee, and it is free when every item ships free. */
    private static function shipping(Collection $rows, ?string $from, ?string $to): float
    {
        $zone = (float) SiteSetting::get($to && $from === $to ? 'shipping_inside' : 'shipping_outside');

        return (float) $rows->reject(fn ($l) => $l->product->free_shipping)
            ->map(fn ($l) => (float) ($l->product->shipping_cost ?? $zone))
            ->max();
    }
}
