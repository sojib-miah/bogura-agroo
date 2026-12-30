<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A counter sale, a purchase, a return of either, or a due the shop let go. */
class Bill extends Model
{
    protected $guarded = [];

    protected $casts = ['subtotal' => 'float', 'discount' => 'float', 'extra' => 'float', 'total' => 'float', 'paid' => 'float', 'returned' => 'float', 'cancelled_at' => 'datetime'];

    protected $appends = ['ref'];

    /** [number prefix, what it does to the stock] */
    public const TYPES = ['sale' => ['S', -1], 'sale_return' => ['SR', 1], 'waiver' => ['W', 0], 'purchase' => ['P', 1], 'purchase_return' => ['PR', -1]];

    public function getRefAttribute(): string
    {
        return self::TYPES[$this->type][0].'-'.$this->no;
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Returns that were not cancelled. */
    public function returns()
    {
        return $this->hasMany(self::class, 'parent_id')->whereNull('cancelled_at');
    }

    public function items()
    {
        return $this->hasMany(BillItem::class);
    }

    public function entries()
    {
        return $this->hasMany(CashEntry::class);
    }
}
