<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $guarded = [];

    protected $casts = ['data' => 'array'];

    /** All settings, with config/marketplace.php filling in anything not saved yet. */
    public static function values(): array
    {
        // Bound to the request container so it is read once per request, never across requests
        if (! app()->bound('site.settings')) {
            $row = static::first();
            app()->instance('site.settings', [
                ...config('marketplace.defaults'),
                ...($row?->data ?? []),
                'logo' => $row?->logo,
                'favicon' => $row?->favaicon,
            ]);
        }

        return app('site.settings');
    }

    public static function get(string $key): mixed
    {
        return static::values()[$key] ?? null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance('site.settings'));
    }

    /** Payment methods the admin has switched on, keyed by method, with the number to send money to. */
    public static function paymentMethods(): array
    {
        $methods = [];

        foreach (config('marketplace.payment_methods') as $key => $label) {
            if ($value = static::get("pay_$key")) {
                $methods[$key] = ['label' => $label, 'number' => $key === 'cod' ? null : $value];
            }
        }

        return $methods;
    }
}
