<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'image',
        'is_active',
    ];

    protected $attributes = ['is_active' => true];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Vendor profile (এক user-এর এক vendor)
     */
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    /** The address on the profile page, offered first at checkout. */
    public function profileAddress(): HasOne
    {
        return $this->hasOne(Address::class)->where('is_profile', true);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function wishlist()
    {
        return $this->belongsToMany(Product::class, 'wishlists');
    }

    /** Shops this person follows. */
    public function following()
    {
        return $this->belongsToMany(Vendor::class, 'shop_followers');
    }

    /** Sold-out products this person is waiting for. */
    public function stockAlerts()
    {
        return $this->belongsToMany(Product::class, 'stock_alerts');
    }

    /** Turn 01712-345678, 8801712345678 or +880 1712 345678 into 01712345678; null when it is not a BD mobile. */
    public static function normalizePhone(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', strtr((string) $value, array_combine(
            ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'],
            range(0, 9),
        )));
        $digits = preg_replace('/^(00)?88(?=01)/', '', $digits);

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    /** Split one "email or phone" value into [column, normalized value]. */
    public static function parseLogin(string $value): array
    {
        $value = trim($value);

        return str_contains($value, '@')
            ? ['email', mb_strtolower($value)]
            : ['phone', static::normalizePhone($value)];
    }

    /**
     * User vendor কিনা
     */
    public function isVendor(): bool
    {
        return $this->vendor !== null;
    }

    /**
     * Vendor approved কিনা
     */
    public function isApprovedVendor(): bool
    {
        return $this->vendor?->status === 'approved';
    }
}
