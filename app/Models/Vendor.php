<?php

namespace App\Models;

use App\Services\Text;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Vendor extends Model
{
    protected $fillable = [
        'user_id',
        'shop_name',
        'slug',
        'description',
        'logo',
        'banner',
        'phone',
        'email',
        'website',
        // Bangladesh geography
        'division',
        'district',
        'upozilla',
        'union_name',
        'city_corporation',
        'pouroshova',
        'word_number',
        'ward',
        'address',
        'postcode',
        'country',
        'latitude',
        'longitude',
        // Business
        'nid_number',
        'trade_license',
        'tin_number',
        'bin_number',
        // Platform
        'status',
        'status_note',
        'payout_method',
        'payout_account',
        'payout_name',
        'commission_rate',
        'rating',
        'total_reviews',
        'is_featured',
        'is_verified',
        // SEO
        'meta_title',
        'meta_description',
    ];

    protected $hidden = ['nid_number', 'trade_license', 'tin_number', 'bin_number', 'payout_account', 'payout_name', 'payout_method', 'commission_rate', 'status_note'];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'rating' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_verified' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    /* ============ Relations ============ */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(VendorTransaction::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'shop_followers');
    }

    /** What the platform owes this shop. Negative = the shop owes the platform. */
    public function balance(): float
    {
        return round((float) $this->transactions()->sum('amount'), 2);
    }

    /** Commission percent for a product: shop rate, then category, then parent category, then global. */
    public function commissionRateFor(Product $product): float
    {
        return (float) ($this->commission_rate
            ?? $product->category?->commission_rate
            ?? $product->category?->parent?->commission_rate
            ?? SiteSetting::get('commission_rate'));
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';

        return static::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base;
    }

    /** What a shop card shows. Load products_count first. */
    public function toCard(): array
    {
        return [...$this->only(['id', 'shop_name', 'slug', 'logo', 'district', 'rating', 'total_reviews', 'is_verified']), 'products_count' => $this->products_count];
    }

    /* ============ Scopes ============ */

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /* ============ Helpers ============ */

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     *Full address string (Bangladesh geography)
     */
    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->word_number ? __('Ward :n', ['n' => Text::num($this->word_number)]) : null,
            ...Area::names($this),
            $this->district ? __($this->district) : null,
            $this->division && $this->division !== $this->district ? __($this->division) : null,
            $this->postcode,
            $this->country ? __($this->country) : null,
        ])->filter()->implode(', ');
    }
}
