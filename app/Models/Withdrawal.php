<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'float', 'processed_at' => 'datetime'];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}
