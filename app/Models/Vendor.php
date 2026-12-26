<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'commission_rate',
        'rating',
        'total_reviews',
        'is_featured',
        'is_verified',
        // SEO
        'meta_title',
        'meta_description',
    ];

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
            $this->word_number ? "Word: {$this->word_number}" : null,
            $this->ward,
            $this->union_name,
            $this->pouroshova,
            $this->city_corporation,
            $this->upozilla,
            $this->district,
            $this->division,
            $this->postcode,
            $this->country,
        ])->filter()->implode(', ');
    }
}