<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One movement of a shop's own money. */
class CashEntry extends Model
{
    protected $guarded = [];

    // Dates stay plain "2026-12-30" text here and in bills
    protected $casts = ['amount' => 'float'];

    public const ACCOUNTS = ['cash', 'bkash', 'nagad', 'rocket', 'bank'];

    public const CATEGORIES = ['Rent', 'Salary', 'Electricity and bills', 'Transport', 'Packaging', 'Marketing', 'Repairs', 'Food and tea', 'Tax and licence', 'Other'];

    /** Kinds the owner writes down by hand, and which way the money goes. */
    public const MANUAL = ['expense' => -1, 'income' => 1, 'owner_in' => 1, 'owner_out' => -1, 'opening' => 1, 'platform' => -1];

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /** Written by hand, so it can be deleted by hand. The rest follows its bill or order. */
    public function getManualAttribute(): bool
    {
        return ! $this->bill_id && ! $this->order_id && $this->kind !== 'withdrawal';
    }
}
