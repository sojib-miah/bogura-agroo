<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Cart;
use App\Services\Orders;
use App\Services\Text;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CartController extends Controller
{
    /** The cart as the pages show it. Commission is left out: it is between the shop and the platform. */
    private function present(?string $district, ?User $user): array
    {
        $quote = Cart::quote(Cart::lines(), $district, session('coupon'), $user);

        return [
            'groups' => array_map(fn ($g) => [
                'shop' => $g['vendor']->only(['id', 'shop_name', 'slug', 'district']),
                'subtotal' => $g['subtotal'], 'shipping' => $g['shipping'], 'tax' => $g['tax'],
                'discount' => round($g['seller_discount'] + $g['platform_discount'], 2), 'total' => $g['total'],
                'lines' => array_map(fn ($i) => [
                    'key' => $i['line']->key, 'quantity' => $i['line']->quantity, 'price' => $i['line']->price,
                    'total' => $i['line']->total, 'available' => $i['line']->available, 'variant' => $i['line']->variant?->name,
                    ...$i['line']->product->only(['name', 'slug', 'thumbnail', 'unit']), 'icon' => $i['line']->product->category?->icon,
                ], $g['items']),
            ], $quote['groups']),
            ...collect($quote)->only(['subtotal', 'discount', 'shipping', 'tax', 'total', 'coupon_error']),
            'coupon' => session('coupon'),
        ];
    }

    public function index(Request $request)
    {
        return Inertia::render('Shop/Cart', ['cart' => fn () => $this->present(null, $request->user())]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer', 'variant_id' => 'nullable|integer', 'quantity' => 'required|integer|min:1|max:999', 'buy_now' => 'boolean']);
        $product = Product::visible()->with('variants')->findOrFail($data['product_id']);
        $variant = $product->variants->firstWhere('id', $data['variant_id'] ?? 0);

        if ($product->variants->isNotEmpty() && ! $variant) {
            throw ValidationException::withMessages(['variant_id' => __('Choose an option first.')]);
        }

        if ($request->user()?->vendor?->id === $product->vendor_id) {
            throw ValidationException::withMessages(['quantity' => __('This is your own product.')]);
        }

        $key = Cart::key($product->id, $variant?->id);
        $quantity = (Cart::items()[$key] ?? 0) + $data['quantity'];
        $available = Cart::available($product, $variant);

        if ($available !== null && $quantity > $available) {
            throw ValidationException::withMessages(['quantity' => $available ? __('Only :n available.', ['n' => Text::num($available)]) : __('This is sold out.')]);
        }

        Cart::set($key, $quantity);

        return $request->boolean('buy_now') ? redirect('/checkout') : back()->with('status', __('Added to your cart.'));
    }

    public function update(Request $request, string $key)
    {
        $request->validate(['quantity' => 'required|integer|min:0|max:999']);

        if (array_key_exists($key, Cart::items())) {
            Cart::set($key, $request->integer('quantity'));
        }

        return back();
    }

    public function coupon(Request $request)
    {
        $code = mb_strtoupper(trim((string) $request->validate(['code' => 'nullable|string|max:40'])['code']));

        if ($code === '') {
            session()->forget('coupon');

            return back();
        }

        $error = Cart::quote(Cart::lines(), null, $code, $request->user())['coupon_error'];

        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        session(['coupon' => $code]);

        return back()->with('status', __('Coupon added.'));
    }

    public function checkout(Request $request)
    {
        if (! Cart::count()) {
            return redirect('/cart');
        }

        $user = $request->user();
        $mine = $user->profileAddress;
        $others = $user->addresses()->where('is_profile', false)->latest('id')->limit(6)->get();
        $district = $request->query('district', ($mine ?? $others->first())?->district);

        return Inertia::render('Shop/Checkout', [
            'cart' => fn () => $this->present($district, $user),
            'mine' => $mine,
            'addresses' => $others,
            'phone' => $user->phone,
            'district' => $district,
            'districts' => Area::districts(),
            'methods' => SiteSetting::paymentMethods(),
        ]);
    }

    public function place(Request $request)
    {
        $methods = array_keys(SiteSetting::paymentMethods());
        $request->merge(['phone' => User::normalizePhone($request->phone) ?? $request->phone]);

        $data = $request->validate([
            ...Area::deliveryRules($request),
            'save_address' => 'boolean',
            'note' => 'nullable|string|max:500',
            'payment_method' => ['required', Rule::in($methods)],
            'payment_sender' => 'exclude_if:payment_method,cod|required|string|max:30',
            'payment_trx' => 'exclude_if:payment_method,cod|required|string|max:60|unique:checkouts,payment_trx',
            'expected_total' => 'required|numeric',
        ], [
            'phone.regex' => __('Enter an 11-digit mobile number, like 01712345678.'),
            'payment_trx.unique' => __('This transaction ID was already used for another order.'),
        ]);

        $user = $request->user();
        $to = [...Area::columns($data), 'name' => $data['name'], 'phone' => $data['phone']];
        $checkout = Orders::place($user, [...$data, ...$to]);

        if ($data['save_address'] ?? false) {
            $user->profileAddress()->updateOrCreate([], [...$to, 'is_profile' => true]);
            $user->addresses()->where($to)->where('is_profile', false)->delete();
        } else {
            $user->addresses()->firstOrCreate($to);
        }

        return redirect('/account/orders?placed='.$checkout->number);
    }
}
