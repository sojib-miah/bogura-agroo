<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Concerns\HandlesOrders;
use App\Http\Controllers\Concerns\SavesCoupons;
use App\Http\Controllers\Concerns\SavesProducts;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Question;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Vendor;
use App\Notifications\Notice;
use App\Services\Images;
use App\Services\Reports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Everything a shop owner does. Every query starts from their own shop, so nothing leaks between shops. */
class SellerController extends Controller
{
    use HandlesOrders, SavesCoupons, SavesProducts;

    private function shop(): Vendor
    {
        return request()->user()->vendor;
    }

    private function own(?int $vendorId): void
    {
        abort_unless($vendorId === $this->shop()->id, 404);
    }

    public function dashboard()
    {
        $shop = $this->shop();
        $done = $shop->orders()->where('status', 'completed');

        return Inertia::render('Seller/Dashboard', [
            'stats' => [
                'sales' => (float) (clone $done)->sum('total'),
                'earned' => (float) (clone $done)->sum('vendor_earning'),
                'commission' => (float) (clone $done)->sum('commission_amount'),
                'balance' => $shop->balance(),
                'open' => $shop->orders()->whereIn('status', ['pending', 'processing'])->count(),
                'products' => $shop->products()->count(),
            ],
            'chart' => Reports::daily($shop->orders()->getQuery(), 'vendor_earning'),
            'orders' => $shop->orders()->with('checkout:id,name,district')->latest('id')->limit(6)->get(),
            'low' => $shop->products()->where('manage_stock', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->orderBy('stock_quantity')->limit(6)->get(['id', 'name', 'stock_quantity', 'unit']),
            'steps' => [
                'details' => filled($shop->address) && filled($shop->phone),
                'logo' => filled($shop->logo),
                'payout' => filled($shop->payout_account),
                'product' => $shop->products()->exists(),
            ],
        ]);
    }

    /* ---------- Products ---------- */

    public function products(Request $request)
    {
        return Inertia::render('Seller/Products', [
            'products' => $this->shop()->products()->with('category:id,name,icon')
                ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%$t%")->orWhere('sku', 'like', "%$t%")))
                ->when($request->status, fn ($q, $s) => match ($s) {
                    'low' => $q->where('manage_stock', true)->whereColumn('stock_quantity', '<=', 'low_stock_threshold'),
                    'waiting' => $q->where('is_approved', false),
                    default => $q->where('status', $s),
                })
                ->latest('id')->paginate(20)->withQueryString(),
            'filters' => (object) $request->only(['q', 'status']),
        ]);
    }

    public function createProduct()
    {
        return Inertia::render('Seller/ProductForm', [...$this->formOptions(), 'product' => null, 'base' => '/seller/products', 'rate' => $this->shop()->commission_rate ?? SiteSetting::get('commission_rate')]);
    }

    public function editProduct(Product $product)
    {
        $this->own($product->vendor_id);

        return Inertia::render('Seller/ProductForm', [...$this->formOptions(), 'product' => $this->formProduct($product), 'base' => '/seller/products', 'rate' => $this->shop()->commissionRateFor($product)]);
    }

    public function storeProduct(Request $request)
    {
        $approved = (bool) SiteSetting::get('product_auto_approve');
        $this->saveProduct($request, new Product(['vendor_id' => $this->shop()->id, 'is_approved' => $approved]));

        return redirect('/seller/products')->with('status', $approved ? 'Product added.' : 'Product added. It goes live once an admin approves it.');
    }

    public function updateProduct(Request $request, Product $product)
    {
        $this->own($product->vendor_id);
        $this->saveProduct($request, $product);

        return redirect('/seller/products')->with('status', 'Product saved.');
    }

    public function deleteProduct(Product $product)
    {
        $this->own($product->vendor_id);
        // The SKU is freed so it can be used again; the row stays for past orders
        $product->update(['sku' => null]);
        $product->delete();

        return back()->with('status', 'Product deleted.');
    }

    /* ---------- Orders ---------- */

    public function orders(Request $request)
    {
        return Inertia::render('Seller/Orders', [
            'orders' => $this->orderList($request, $this->shop()->orders()),
            'filters' => (object) $request->only(['q', 'status']), 'base' => '/seller',
        ]);
    }

    public function order(Order $order)
    {
        $this->own($order->vendor_id);

        return Inertia::render('Seller/Order', ['order' => $order->load(['checkout', 'items.product:id,slug', 'vendor:id,shop_name', 'user:id,name']), 'base' => '/seller']);
    }

    public function updateOrder(Request $request, Order $order)
    {
        $this->own($order->vendor_id);

        // Once a parcel is out, only the platform can cancel it
        if ($request->status === 'cancelled' && $order->status === 'shipped') {
            throw ValidationException::withMessages(['status' => 'This parcel is already on the way. Ask support to cancel it.']);
        }

        return $this->moveOrder($request, $order);
    }

    public function returnOrder(Request $request, Order $order)
    {
        $this->own($order->vendor_id);

        return $this->answerReturn($request, $order);
    }

    /* ---------- Wallet ---------- */

    public function wallet()
    {
        $shop = $this->shop();

        return Inertia::render('Seller/Wallet', [
            'balance' => $shop->balance(),
            'transactions' => $shop->transactions()->latest('id')->paginate(20),
            'withdrawals' => $shop->withdrawals()->latest('id')->limit(10)->get(),
            'payout' => $shop->makeVisible(['payout_method', 'payout_account', 'payout_name'])->only(['payout_method', 'payout_account', 'payout_name']),
            'minimum' => (float) SiteSetting::get('min_withdrawal'),
            'methods' => config('marketplace.payout_methods'),
        ]);
    }

    public function withdraw(Request $request)
    {
        $amount = round((float) $request->validate(['amount' => 'required|numeric|min:'.max(1, (float) SiteSetting::get('min_withdrawal'))])['amount'], 2);

        DB::transaction(function () use ($amount) {
            $shop = Vendor::lockForUpdate()->findOrFail($this->shop()->id);

            if (! $shop->payout_method || ! $shop->payout_account) {
                throw ValidationException::withMessages(['amount' => 'Add your payout account in Shop settings first.']);
            }

            if ($amount > $shop->balance()) {
                throw ValidationException::withMessages(['amount' => 'You can withdraw up to ৳'.number_format(max(0, $shop->balance()), 2).'.']);
            }

            // The money leaves the balance now, so it cannot be asked for twice
            $shop->withdrawals()->create(['amount' => $amount, 'method' => $shop->payout_method, 'account' => $shop->payout_account, 'account_name' => $shop->payout_name]);
            $shop->transactions()->create(['type' => 'withdrawal', 'amount' => -$amount, 'note' => 'Withdrawal requested']);
        });

        return back()->with('status', 'Withdrawal requested.');
    }

    /* ---------- Coupons ---------- */

    public function coupons()
    {
        return Inertia::render('Seller/Coupons', ['coupons' => Coupon::where('vendor_id', $this->shop()->id)->latest('id')->paginate(20), 'base' => '/seller/coupons']);
    }

    public function storeCoupon(Request $request)
    {
        return $this->saveCoupon($request, new Coupon(['vendor_id' => $this->shop()->id]));
    }

    public function updateCoupon(Request $request, Coupon $coupon)
    {
        $this->own($coupon->vendor_id);

        return $this->saveCoupon($request, $coupon);
    }

    public function deleteCoupon(Coupon $coupon)
    {
        $this->own($coupon->vendor_id);
        $coupon->delete();

        return back()->with('status', 'Coupon deleted.');
    }

    /* ---------- Reviews and questions ---------- */

    public function feedback()
    {
        $shop = $this->shop();

        return Inertia::render('Seller/Feedback', [
            'questions' => Question::whereHas('product', fn ($q) => $q->where('vendor_id', $shop->id))->with(['product:id,name,slug', 'user:id,name'])
                ->orderByRaw('answer is not null')->latest('id')->limit(50)->get(),
            'reviews' => Review::where('vendor_id', $shop->id)->with(['product:id,name,slug', 'user:id,name'])->latest('id')->paginate(20),
        ]);
    }

    public function replyReview(Request $request, Review $review)
    {
        $this->own($review->vendor_id);
        $review->update($request->validate(['reply' => 'nullable|string|max:1000']));

        return back()->with('status', 'Reply saved.');
    }

    public function answer(Request $request, Question $question)
    {
        $this->own($question->product->vendor_id);
        $question->update($request->validate(['answer' => 'required|string|max:1000']));
        $question->user->notify(new Notice('Your question was answered', $question->product->name, '/product/'.$question->product->slug));

        return back()->with('status', 'Answer published.');
    }

    /* ---------- Shop settings ---------- */

    public function settings()
    {
        $shop = $this->shop();

        return Inertia::render('Seller/Settings', [
            'shop' => $shop->makeVisible($shop->getHidden())->toArray(),
            'rate' => $shop->commission_rate ?? SiteSetting::get('commission_rate'),
            'districts' => config('marketplace.districts'),
            'methods' => config('marketplace.payout_methods'),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $shop = $this->shop();
        $text = 'nullable|string|max:255';

        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:255', Rule::unique('vendors')->ignore($shop)],
            'description' => 'nullable|string|max:5000',
            'phone' => $text, 'email' => 'nullable|email|max:255', 'website' => 'nullable|url:http,https|max:255',
            'division' => ['required', Rule::in(array_keys(config('marketplace.districts')))],
            'district' => ['required', Rule::in(config('marketplace.districts')[$request->division] ?? [])],
            'upozilla' => $text, 'union_name' => $text, 'city_corporation' => $text, 'pouroshova' => $text, 'word_number' => $text,
            'address' => 'nullable|string|max:500', 'postcode' => 'nullable|string|max:10',
            'nid_number' => $text, 'trade_license' => $text, 'tin_number' => $text, 'bin_number' => $text,
            'payout_method' => ['nullable', Rule::in(array_keys(config('marketplace.payout_methods')))],
            'payout_account' => 'required_with:payout_method|nullable|string|max:255', 'payout_name' => $text,
            'meta_title' => $text, 'meta_description' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120', 'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
        ]);

        $data['logo'] = Images::replace($request->file('logo'), $shop->logo, 'vendors', 400);
        $data['banner'] = Images::replace($request->file('banner'), $shop->banner, 'vendors', 1600);
        $shop->update($data);

        return back()->with('status', 'Shop saved.');
    }
}
