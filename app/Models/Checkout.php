<?php

namespace App\Models;

use App\Models\Concerns\HasPlace;
use Illuminate\Database\Eloquent\Model;

class Checkout extends Model
{
    use HasPlace;

    protected $guarded = [];

    protected $casts = ['total' => 'float', 'discount' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
