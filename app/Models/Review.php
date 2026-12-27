<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = [];

    protected $casts = ['is_visible' => 'boolean', 'rating' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    /** Recalculate the averages shown on the product and on its shop. */
    public function refreshAverages(): void
    {
        $product = static::where('product_id', $this->product_id)->where('is_visible', true);
        Product::withTrashed()->whereKey($this->product_id)->update([
            'rating' => round((float) $product->avg('rating'), 2),
            'reviews_count' => $product->count(),
        ]);

        $shop = static::where('vendor_id', $this->vendor_id)->where('is_visible', true);
        Vendor::whereKey($this->vendor_id)->update([
            'rating' => round((float) $shop->avg('rating'), 2),
            'total_reviews' => $shop->count(),
        ]);
    }
}
