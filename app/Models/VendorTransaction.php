<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorTransaction extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'float'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
