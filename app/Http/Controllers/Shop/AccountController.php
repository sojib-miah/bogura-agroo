<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\Notice;
use App\Services\Images;
use App\Services\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function orders(Request $request)
    {
        return Inertia::render('Account/Orders', [
            'orders' => $request->user()->orders()->with(['vendor:id,shop_name,slug', 'items:id,order_id,product_name,variant_name,thumbnail,quantity', 'checkout:id,number,payment_status,payment_method'])
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(10)->withQueryString()
                ->through(fn ($o) => $o->makeHidden(['commission_amount', 'vendor_earning'])),
            'placed' => $request->query('placed'),
            'status' => $request->status,
        ]);
    }

    public function order(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return Inertia::render('Account/Order', [
            'order' => $order->load(['checkout', 'vendor:id,shop_name,slug,phone', 'items.review', 'items.product:id,slug,is_returnable,return_days'])
                ->makeHidden(['commission_amount', 'vendor_earning'])->setRelation('items', $order->items->makeHidden(['commission_rate', 'commission_amount', 'vendor_amount'])),
            'to' => $order->checkout->full_address,
            'canReturn' => $this->canReturn($order),
        ]);
    }

    private function canReturn(Order $order): bool
    {
        return $order->status === 'completed' && ! $order->return_status && $order->completed_at
            && $order->items->contains(fn ($i) => $i->product?->is_returnable && $order->completed_at->copy()->addDays($i->product->return_days ?: 7)->isFuture());
    }

    public function cancel(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== 'pending') {
            throw ValidationException::withMessages(['status' => __('The shop has already started on this order. Contact them to cancel it.')]);
        }

        Orders::move($order, 'cancelled', ['cancel_reason' => $request->validate(['reason' => 'nullable|string|max:200'])['reason'] ?? 'Cancelled by the customer']);
        $order->vendor->user->notify(new Notice('Order :order was cancelled', 'The customer cancelled it.', "/seller/orders/{$order->id}", ['order' => $order->order_number]));

        return back()->with('status', __('Order cancelled.'));
    }

    public function requestReturn(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => 'required|string|max:200']);
        abort_unless($this->canReturn($order->load('items.product')), 422);

        $order->update(['return_status' => 'requested', 'return_reason' => $data['reason']]);
        $order->vendor->user->notify(new Notice('Return requested for :order', $data['reason'], "/seller/orders/{$order->id}", ['order' => $order->order_number]));

        return back()->with('status', __('Return requested. The shop will answer soon.'));
    }

    public function review(Request $request, OrderItem $item)
    {
        abort_unless($item->order->user_id === $request->user()->id && $item->order->status === 'completed', 404);
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:1500']);

        Review::updateOrCreate(['order_item_id' => $item->id], [
            ...$data, 'product_id' => $item->product_id, 'vendor_id' => $item->order->vendor_id, 'user_id' => $request->user()->id,
        ])->refreshAverages();

        return back()->with('status', __('Thanks for the review.'));
    }

    public function ask(Request $request, Product $product)
    {
        $product->questions()->create([...$request->validate(['question' => 'required|string|min:5|max:500']), 'user_id' => $request->user()->id]);
        $product->vendor->user->notify(new Notice('New question', $product->name, '/seller/feedback'));

        return back()->with('status', __('Question sent. It shows here once the shop answers.'));
    }

    public function wishlist(Request $request)
    {
        return Inertia::render('Account/Wishlist', ['products' => $request->user()->wishlist()->visible()->forCard()->get()->map->toCard()]);
    }

    public function toggleWish(Request $request, Product $product)
    {
        $added = $request->user()->wishlist()->toggle($product->id)['attached'];

        return back()->with('status', $added ? __('Saved to your wishlist.') : __('Removed from your wishlist.'));
    }

    public function follow(Request $request, Vendor $vendor)
    {
        abort_unless($vendor->isApproved(), 404);
        $added = $request->user()->following()->toggle($vendor->id)['attached'];

        return back()->with('status', $added ? __('Following :shop. We will tell you about new products.', ['shop' => $vendor->shop_name]) : __('You no longer follow :shop.', ['shop' => $vendor->shop_name]));
    }

    public function following(Request $request)
    {
        return Inertia::render('Account/Following', [
            'shops' => $request->user()->following()->approved()->withCount(['products' => fn ($q) => $q->where('status', 'active')->where('is_approved', true)])
                ->orderBy('shop_name')->get()->map->toCard(),
        ]);
    }

    public function stockAlert(Request $request, Product $product)
    {
        $added = $request->user()->stockAlerts()->toggle($product->id)['attached'];

        return back()->with('status', $added ? __('We will tell you when it is back.') : __('Reminder removed.'));
    }

    public function notifications(Request $request)
    {
        $list = $request->user()->notifications()->limit(50)->get(['id', 'data', 'read_at', 'created_at']);
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return Inertia::render('Account/Notifications', ['list' => $list]);
    }

    public function profile(Request $request)
    {
        return Inertia::render('Account/Profile', [
            'user' => $request->user()->only(['name', 'email', 'phone', 'image']),
            'mine' => $request->user()->profileAddress,
            'addresses' => $request->user()->addresses()->where('is_profile', false)->latest('id')->get(),
            'districts' => Area::districts(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'email' => $request->email ? mb_strtolower(trim($request->email)) : null,
            'phone' => $request->phone ? (User::normalizePhone($request->phone) ?? $request->phone) : null,
        ]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'required_without:email', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users')->ignore($user)],
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'new_password' => 'nullable|string|min:6|confirmed',
            'old_password' => 'nullable|string',
        ], ['phone.regex' => __('Enter an 11-digit mobile number, like 01712345678.')]);

        // The login details are what protects the account, so changing them needs the current password
        $changesLogin = $data['email'] !== $user->email || $data['phone'] !== $user->phone || filled($data['new_password'] ?? null);
        if ($changesLogin && ! Hash::check((string) $request->old_password, $user->password)) {
            throw ValidationException::withMessages(['old_password' => __('Enter your current password to change your email, phone or password.')]);
        }

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
        $user->image = Images::replace($request->file('image'), $user->image, 'avatars', 300);
        if (filled($data['new_password'] ?? null)) {
            $user->password = $data['new_password'];
        }
        $user->save();

        return back()->with('status', __('Profile saved.'));
    }

    /** The customer's own address, the one checkout offers first. */
    public function saveAddress(Request $request)
    {
        $request->merge(['phone' => User::normalizePhone($request->phone) ?? $request->phone]);
        $data = $request->validate(Area::deliveryRules($request), ['phone.regex' => __('Enter an 11-digit mobile number, like 01712345678.')]);

        $request->user()->profileAddress()->updateOrCreate([], [...Area::columns($data), 'name' => $data['name'], 'phone' => $data['phone'], 'is_profile' => true]);

        return back()->with('status', __('Address saved.'));
    }

    public function deleteAddress(Request $request, int $id)
    {
        $request->user()->addresses()->whereKey($id)->delete();

        return back()->with('status', __('Address removed.'));
    }

    /** A printable invoice for the customer, the shop, or an admin. */
    public function invoice(Request $request, Order $order)
    {
        $user = $request->user();
        abort_unless($order->user_id === $user->id || $user->vendor?->id === $order->vendor_id || $user->can('view orders') && $user->can('access admin'), 404);

        $order->load(['checkout', 'items', 'vendor:id,shop_name,phone,email,address,district,bin_number']);
        $order->vendor->makeVisible('bin_number');
        $order->checkout->append('full_address');

        return Inertia::render('Account/Invoice', [
            'order' => $order->makeHidden(['commission_amount', 'vendor_earning'])->setRelation('items', $order->items->makeHidden(['commission_rate', 'commission_amount', 'vendor_amount'])),
        ]);
    }
}
