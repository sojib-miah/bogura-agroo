<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The super admin can do everything, including permissions added later
        Gate::before(fn ($user) => $user->hasRole('sup_admin') ? true : null);

        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('chat', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));

        Category::saved(fn () => Cache::forget('menu.categories'));
        Category::deleted(fn () => Cache::forget('menu.categories'));
    }
}
