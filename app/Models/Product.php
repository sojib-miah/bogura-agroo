<?php

namespace App\Models;

use App\Services\Alerts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vendor_id',
        'category_id',
        'brand_id',
        // Basic
        'name',
        'slug',
        'short_description',
        'description',
        // Identifiers
        'sku',
        'part_no',
        'product_code',
        'barcode',
        'model_number',
        'hsn_code',
        // Pricing
        'price',
        'compare_price',
        'cost_price',
        'special_price',
        'special_price_start',
        'special_price_end',
        // Tax
        'tax_rate',
        'tax_included',
        // Stock
        'stock_quantity',
        'low_stock_threshold',
        'manage_stock',
        'in_stock',
        'backorders',
        // Shipping
        'weight',
        'length',
        'width',
        'height',
        'free_shipping',
        'shipping_cost',
        // Warranty
        'warranty_type',
        'warranty_duration',
        'warranty_details',
        // Media
        'thumbnail',
        'video_url',
        // Status
        'status',
        'is_featured',
        'is_new',
        'is_best_seller',
        'is_returnable',
        'return_days',
        // SEO
        'meta_title',
        'meta_description',
        'meta_keywords',
        // Analytics
        'views_count',
        'sales_count',
        'rating',
        'reviews_count',
        'unit',
        'specs',
        'is_approved',
    ];

    // Never sent to the storefront; the seller form asks for it explicitly
    protected $hidden = ['cost_price'];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'special_price' => 'decimal:2',
        'special_price_start' => 'datetime',
        'special_price_end' => 'datetime',
        'tax_rate' => 'decimal:2',
        'tax_included' => 'boolean',
        'weight' => 'decimal:3',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'free_shipping' => 'boolean',
        'manage_stock' => 'boolean',
        'in_stock' => 'boolean',
        'backorders' => 'boolean',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_returnable' => 'boolean',
        'return_days' => 'integer',
        'views_count' => 'integer',
        'sales_count' => 'integer',
        'rating' => 'float',
        'specs' => 'array',
        'is_approved' => 'boolean',
        'announced_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(Alerts::product(...));
        static::updated(Alerts::product(...));
    }

    /* ============ Relations ============ */

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /* ============ Scopes ============ */

    /** Everything a customer is allowed to see and buy. */
    public function scopeVisible($query)
    {
        return $query->where('products.status', 'active')->where('products.is_approved', true)
            ->whereHas('vendor', fn ($q) => $q->where('status', 'approved'));
    }

    public function scopeInStock($query)
    {
        return $query->where('in_stock', true)->where(fn ($q) => $q
            ->where('manage_stock', false)->orWhere('backorders', true)->orWhere('stock_quantity', '>', 0));
    }

    /** On sale right now, with a closing time. */
    public function scopeFlash($query)
    {
        return $query->where('special_price', '>', 0)->where('special_price_end', '>', now())
            ->where(fn ($q) => $q->whereNull('special_price_start')->orWhere('special_price_start', '<=', now()));
    }

    /** SQL twin of effective_price, for sorting and filtering. */
    public static function priceSql(): string
    {
        $now = "'".now()->toDateTimeString()."'";

        return "(case when special_price > 0 and (special_price_start is null or special_price_start <= $now)"
            ." and (special_price_end is null or special_price_end >= $now) then special_price else price end)";
    }

    /** The columns and relations a product card needs, and nothing more. */
    public function scopeForCard($query)
    {
        return $query->select($this->qualifyColumns([
            'id', 'vendor_id', 'category_id', 'name', 'slug', 'thumbnail', 'price', 'compare_price', 'special_price',
            'special_price_start', 'special_price_end', 'stock_quantity', 'low_stock_threshold', 'manage_stock', 'in_stock',
            'backorders', 'rating', 'reviews_count', 'sales_count', 'unit', 'free_shipping',
        ]))->with(['vendor:id,shop_name,slug,district', 'category:id,icon'])->withCount('variants');
    }

    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'thumbnail' => $this->thumbnail,
            'price' => $this->effective_price,
            'was' => $this->was_price,
            'off' => $this->discount_percent,
            'stock' => $this->stock_status,
            'rating' => $this->rating,
            'reviews' => $this->reviews_count,
            'sold' => $this->sales_count,
            'unit' => $this->unit,
            'free_shipping' => $this->free_shipping,
            'has_variants' => $this->variants_count > 0,
            'icon' => $this->category?->icon,
            'shop' => ['id' => $this->vendor_id, 'name' => $this->vendor?->shop_name, 'slug' => $this->vendor?->slug, 'district' => $this->vendor?->district],
        ];
    }

    /** Put pieces on the shelf (+) or take them off (-). Products that are not counted are left alone. */
    public static function moveStock(?int $id, ?int $variantId, int $change): void
    {
        $product = $id ? static::withTrashed()->find($id) : null;

        if (! $product?->manage_stock) {
            return;
        }
        if ($variantId) {
            ProductVariant::whereKey($variantId)->increment('stock_quantity', $change);
        }
        $product->increment('stock_quantity', $change);
    }

    /* ============ Accessors ============ */

    public function getOnSpecialAttribute(): bool
    {
        return $this->special_price > 0
            && (! $this->special_price_start || $this->special_price_start->isPast())
            && (! $this->special_price_end || $this->special_price_end->isFuture());
    }

    /** What the customer pays right now. */
    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->on_special ? $this->special_price : $this->price);
    }

    /** The higher price to strike through, if there is one. */
    public function getWasPriceAttribute(): ?float
    {
        $was = max((float) $this->compare_price, $this->on_special ? (float) $this->price : 0);

        return $was > $this->effective_price ? $was : null;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        return $this->was_price ? (int) round(($this->was_price - $this->effective_price) / $this->was_price * 100) : null;
    }

    public function getStockStatusAttribute(): string
    {
        return match (true) {
            ! $this->in_stock => 'out_of_stock',
            ! $this->manage_stock => 'in_stock',
            $this->stock_quantity <= 0 => $this->backorders ? 'backorder' : 'out_of_stock',
            $this->stock_quantity <= $this->low_stock_threshold => 'low_stock',
            default => 'in_stock',
        };
    }
}
