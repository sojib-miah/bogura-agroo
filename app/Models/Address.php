<?php

namespace App\Models;

use App\Models\Concerns\HasPlace;
use Illuminate\Database\Eloquent\Model;

/** Where a customer gets parcels. One of them is on the profile; the rest were typed in at checkout. */
class Address extends Model
{
    use HasPlace;

    protected $guarded = [];

    protected $casts = ['is_profile' => 'boolean'];

    protected $appends = ['full_address'];
}
