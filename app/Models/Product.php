<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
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
    ];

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
    ];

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

    /* ============ Scopes ============ */

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('in_stock', true)->where('stock_quantity', '>', 0);
    }

    /* ============ Accessors ============ */

    /**
     * Discount percentage (compare_price vs price)
     */
    public function getDiscountPercentAttribute(): ?int
    {
        if (!$this->compare_price || $this->compare_price <= $this->price) {
            return null;
        }
        return (int) round((($this->compare_price - $this->price) / $this->compare_price) * 100);
    }

    /**
     * Effective price (special price active হলে সেটা, নাহলে price)
     */
    public function getEffectivePriceAttribute(): float
    {
        $now = now();

        if (
            $this->special_price &&
            $this->special_price_start &&
            $this->special_price_end &&
            $now->between($this->special_price_start, $this->special_price_end)
        ) {
            return (float) $this->special_price;
        }

        return (float) $this->price;
    }

    /**
     * Stock status
     */
    public function getStockStatusAttribute(): string
    {
        if (!$this->manage_stock) {
            return 'in_stock';
        }
        if ($this->stock_quantity <= 0) {
            return $this->backorders ? 'backorder' : 'out_of_stock';
        }
        if ($this->stock_quantity <= $this->low_stock_threshold) {
            return 'low_stock';
        }
        return 'in_stock';
    }
}