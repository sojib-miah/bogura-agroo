<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A customer or supplier in one shop's own books. They do not need an account on the site. */
class Party extends Model
{
    protected $guarded = [];

    protected $casts = ['opening' => 'float', 'balance' => 'float'];

    /** What is still due: a customer owes it to the shop, the shop owes it to a supplier. Negative = paid too much. */
    public const BALANCE = "(parties.opening
        + coalesce((select sum(case when b.type in ('sale', 'purchase') then b.total else -b.total end) from bills b where b.party_id = parties.id and b.cancelled_at is null), 0)
        + (case when parties.type = 'customer' then -1 else 1 end) * coalesce((select sum(c.amount) from cash_entries c where c.party_id = parties.id), 0))";

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function entries()
    {
        return $this->hasMany(CashEntry::class);
    }

    public function scopeWithBalance($query)
    {
        return $query->select('parties.*')->selectRaw('round('.self::BALANCE.', 2) as balance');
    }
}
