<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Notifications\Notice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Tells customers about products they care about: new in a shop they follow, cheaper, or back in stock. */
class Alerts
{
    private const WATCHED = ['price', 'special_price', 'special_price_start', 'special_price_end', 'stock_quantity', 'in_stock', 'manage_stock', 'backorders', 'status', 'is_approved'];

    /** Called after a product is created or updated, while its original values are still there. */
    public static function product(Product $product): void
    {
        if (! $product->wasRecentlyCreated && ! $product->wasChanged(self::WATCHED)) {
            return;
        }
        if ($product->status !== 'active' || $product->is_approved === false || $product->vendor?->status !== 'approved') {
            return;
        }

        $url = "/product/{$product->slug}";

        if (! $product->announced_at) {
            $product->announced_at = now();
            DB::table('products')->where('id', $product->id)->update(['announced_at' => now()]);
            static::send($product->vendor->followers()->pluck('users.id'), 'New from :shop', $product->name, $url, ['shop' => $product->vendor->shop_name]);
        }

        if (! $product->wasChanged(self::WATCHED)) {
            return;
        }

        $before = (new Product)->setRawAttributes($product->getRawOriginal());

        // At most one price message a day for each product
        if ($product->effective_price < $before->effective_price && Cache::add("price-drop.{$product->id}", 1, now()->addDay())) {
            static::send(DB::table('wishlists')->where('product_id', $product->id)->pluck('user_id'),
                'Price drop on your wishlist', ':product is now :amount', $url, ['product' => $product->name, 'amount' => '৳'.number_format($product->effective_price)]);
        }

        if ($before->stock_status === 'out_of_stock' && $product->stock_status !== 'out_of_stock') {
            $waiting = DB::table('stock_alerts')->where('product_id', $product->id)->pluck('user_id');
            static::send($waiting, 'Back in stock', $product->name, $url);
            DB::table('stock_alerts')->where('product_id', $product->id)->whereIn('user_id', $waiting)->delete();
        }
    }

    /** One insert for many people, instead of one query each. */
    public static function send(iterable $userIds, string $title, string $body, string $url, array $put = []): void
    {
        $data = json_encode(['title' => $title, 'body' => $body, 'url' => $url, 'put' => (object) $put], JSON_UNESCAPED_UNICODE);

        collect($userIds)->chunk(500)->each(fn ($ids) => DB::table('notifications')->insert($ids->map(fn ($id) => [
            'id' => (string) Str::uuid(), 'type' => Notice::class, 'notifiable_type' => User::class, 'notifiable_id' => $id,
            'data' => $data, 'created_at' => now(), 'updated_at' => now(),
        ])->values()->all()));
    }
}
