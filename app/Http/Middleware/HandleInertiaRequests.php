<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\SiteSetting;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $panel = $request->is('admin*', 'seller*');

        return [
            ...parent::share($request),
            'flash' => fn () => [
                'status' => $request->session()->get('status'),
                'error' => $request->session()->get('error'),
            ],
            'auth' => fn () => ['user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'contact' => $user->email ?? $user->phone,
                'image' => $user->image,
                'can' => $user->can('access admin') ? $user->getAllPermissions()->pluck('name') : [],
                'super' => $user->hasRole('sup_admin'),
                'shop' => $user->vendor?->only(['id', 'shop_name', 'slug', 'status', 'status_note']),
                'unread' => $user->unreadNotifications()->count(),
            ] : null],
            'site' => fn () => collect(SiteSetting::values())->only(['name', 'tagline', 'logo', 'phone', 'email', 'address', 'facebook', 'whatsapp', 'notice', 'notice_link', 'pay_cod']),
            'cartCount' => fn () => Cart::count(),
            'categories' => fn () => $panel ? [] : static::categories(),
        ];
    }

    /** The category menu, cached because every storefront page needs it. */
    public static function categories(): array
    {
        return Cache::remember('menu.categories', 3600, fn () => Category::active()->root()
            ->with(['children' => fn ($q) => $q->active()->select('id', 'parent_id', 'name', 'slug')])
            ->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon', 'image'])->toArray());
    }
}
