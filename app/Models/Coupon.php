<?php

namespace App\Models;

use App\Services\Text;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = [];

    protected $casts = [
        'value' => 'float',
        'min_order' => 'float',
        'max_discount' => 'float',
        'once_per_user' => 'boolean',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'ends_at' => 'datetime',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    /** Vouchers the owner wants customers to see, that still work. */
    public function scopeShown($query)
    {
        return $query->where('is_public', true)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->select(['id', 'vendor_id', 'code', 'type', 'value', 'min_order', 'max_discount', 'ends_at'])->latest('id')->limit(6);
    }

    /** Why this coupon cannot be used right now, or null when it can. */
    public function problem(?User $user, float $amount): ?string
    {
        return match (true) {
            ! $this->is_active, $this->ends_at?->isPast() => __('This coupon has expired.'),
            $this->usage_limit && $this->used_count >= $this->usage_limit => __('This coupon has been fully used.'),
            $amount <= 0 => __('This coupon does not apply to anything in your cart.'),
            $amount < $this->min_order => __('Spend at least :amount to use this coupon.', ['amount' => '৳'.Text::num(number_format($this->min_order))]),
            $this->once_per_user && $user && Checkout::where('user_id', $user->id)->where('coupon_id', $this->id)
                ->whereHas('orders', fn ($q) => $q->where('status', '!=', 'cancelled'))->exists() => __('You have already used this coupon.'),
            default => null,
        };
    }

    public function discountFor(float $amount): float
    {
        $discount = $this->type === 'percent' ? $amount * $this->value / 100 : $this->value;

        if ($this->type === 'percent' && $this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return round(min($discount, $amount), 2);
    }
}
