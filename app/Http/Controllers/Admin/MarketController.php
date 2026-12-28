<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesOrders;
use App\Http\Controllers\Concerns\SavesCoupons;
use App\Http\Controllers\Concerns\SavesProducts;
use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorTransaction;
use App\Models\Withdrawal;
use App\Notifications\Notice;
use App\Services\Orders;
use App\Services\Reports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** The business side of the admin panel: shops, products, orders and money. */
class MarketController extends Controller
{
    use HandlesOrders, SavesCoupons, SavesProducts;

    public function dashboard(Request $request)
    {
        $done = Order::where('status', 'completed');

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'sales' => (float) (clone $done)->sum('total'),
                'commission' => (float) (clone $done)->sum('commission_amount'),
                'month' => (float) (clone $done)->where('completed_at', '>=', now()->startOfMonth())->sum('commission_amount'),
                'orders' => Order::count(),
                'customers' => User::whereDoesntHave('roles', fn ($q) => $q->where('name', '!=', 'user'))->count(),
                'shops' => Vendor::approved()->count(),
                'products' => Product::count(),
                'owed' => (float) VendorTransaction::sum('amount'),
            ],
            'todo' => [
                ['label' => 'Shops to approve', 'count' => Vendor::pending()->count(), 'url' => '/admin/vendors?status=pending', 'can' => 'view vendors'],
                ['label' => 'Payments to verify', 'count' => Checkout::where('payment_status', 'pending')->count(), 'url' => '/admin/payments', 'can' => 'manage payments'],
                ['label' => 'Withdrawals to pay', 'count' => Withdrawal::where('status', 'pending')->count(), 'url' => '/admin/withdrawals', 'can' => 'manage withdrawals'],
                ['label' => 'Products to approve', 'count' => Product::where('is_approved', false)->count(), 'url' => '/admin/products?status=waiting', 'can' => 'view products'],
                ['label' => 'Refunds to send', 'count' => Order::where('refund_status', 'due')->count(), 'url' => '/admin/orders?status=refunds', 'can' => 'view orders'],
                ['label' => 'Unread messages', 'count' => ContactMessage::where('is_read', false)->count(), 'url' => '/admin/messages', 'can' => 'manage content'],
            ],
            'chart' => Reports::daily(Order::query(), 'commission_amount'),
            'orders' => $request->user()->can('view orders') ? Order::with(['vendor:id,shop_name', 'checkout:id,name,district'])->latest('id')->limit(8)->get() : [],
        ]);
    }

    /* ---------- Shops ---------- */

    public function vendors(Request $request)
    {
        return Inertia::render('Admin/Vendors', [
            'vendors' => Vendor::with('user:id,name,email,phone')->withCount(['products', 'orders'])->withSum('transactions as balance', 'amount')
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('shop_name', 'like', "%$t%")->orWhere('district', 'like', "%$t%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%$t%")->orWhere('phone', 'like', "%$t%"))))
                ->latest('id')->paginate(20)->withQueryString()->through(fn ($v) => $v->makeVisible($v->getHidden())->append('full_address')),
            'filters' => (object) $request->only(['q', 'status']),
            'rate' => (float) SiteSetting::get('commission_rate'),
        ]);
    }

    public function vendorStatus(Request $request, Vendor $vendor)
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected,suspended', 'status_note' => 'nullable|string|max:250']);
        $vendor->update(['status_note' => null, ...$data]);
        $vendor->user->notify(new Notice("Your shop is {$data['status']}", $data['status_note'] ?? $vendor->shop_name, '/seller'));

        return back()->with('status', __(":shop is now {$data['status']}.", ['shop' => $vendor->shop_name]));
    }

    /** An empty rate means "use the category or global rate". Only new orders are affected. */
    public function vendorCommission(Request $request, Vendor $vendor)
    {
        $vendor->update($request->validate(['commission_rate' => 'nullable|numeric|min:0|max:100']) + ['commission_rate' => null]);

        return back()->with('status', __('Commission saved for :shop.', ['shop' => $vendor->shop_name]));
    }

    public function vendorFlags(Request $request, Vendor $vendor)
    {
        $vendor->update($request->validate(['is_featured' => 'sometimes|boolean', 'is_verified' => 'sometimes|boolean']));

        return back()->with('status', __('Shop saved.'));
    }

    public function vendorAdjust(Request $request, Vendor $vendor)
    {
        $data = $request->validate(['amount' => 'required|numeric|not_in:0|between:-9999999,9999999', 'note' => 'required|string|max:200']);
        $vendor->transactions()->create([...$data, 'type' => 'adjustment']);
        $vendor->user->notify(new Notice('Wallet adjusted', $data['note'], '/seller/wallet'));

        return back()->with('status', __('Wallet adjusted.'));
    }

    public function deleteVendor(Vendor $vendor)
    {
        if ($vendor->orders()->exists() || $vendor->transactions()->exists()) {
            return back()->with('error', __('This shop has orders or money on record. Suspend it instead.'));
        }

        $vendor->user->removeRole('vendor');
        $vendor->user->assignRole('user');
        $vendor->delete();

        return back()->with('status', __(':shop deleted.', ['shop' => $vendor->shop_name]));
    }

    /* ---------- Products ---------- */

    public function products(Request $request)
    {
        return Inertia::render('Admin/Products', [
            'products' => Product::with(['vendor:id,shop_name,slug,status', 'category:id,name,icon'])
                ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%$t%")->orWhere('sku', 'like', "%$t%")->orWhereHas('vendor', fn ($v) => $v->where('shop_name', 'like', "%$t%"))))
                ->when($request->status, fn ($q, $s) => match ($s) {
                    'waiting' => $q->where('is_approved', false),
                    'featured' => $q->where('is_featured', true),
                    default => $q->where('status', $s),
                })->latest('id')->paginate(20)->withQueryString(),
            'filters' => (object) $request->only(['q', 'status']),
        ]);
    }

    public function productFlags(Request $request, Product $product)
    {
        $approvedBefore = $product->is_approved;
        $product->update($request->validate(['is_approved' => 'sometimes|boolean', 'is_featured' => 'sometimes|boolean', 'is_best_seller' => 'sometimes|boolean']));

        if ($product->is_approved !== $approvedBefore) {
            $product->vendor->user->notify(new Notice($product->is_approved ? 'Product approved' : 'Product taken offline', $product->name, '/seller/products'));
        }

        return back()->with('status', __('Product saved.'));
    }

    public function createProduct()
    {
        return Inertia::render('Seller/ProductForm', [...$this->formOptions(), 'product' => null, 'base' => '/admin/products', 'rate' => null,
            'shops' => Vendor::approved()->orderBy('shop_name')->get(['id', 'shop_name'])]);
    }

    public function storeProduct(Request $request)
    {
        $vendor = $request->validate(['vendor_id' => 'required|exists:vendors,id'], ['vendor_id.required' => __('Choose the shop that sells this.')])['vendor_id'];
        $this->saveProduct($request, new Product(['vendor_id' => $vendor, 'is_approved' => true]));

        return redirect('/admin/products')->with('status', __('Product added.'));
    }

    public function editProduct(Product $product)
    {
        return Inertia::render('Seller/ProductForm', [...$this->formOptions(), 'product' => $this->formProduct($product), 'base' => '/admin/products', 'rate' => $product->vendor->commissionRateFor($product)]);
    }

    public function updateProduct(Request $request, Product $product)
    {
        $this->saveProduct($request, $product);

        return redirect('/admin/products')->with('status', __('Product saved.'));
    }

    public function deleteProduct(Product $product)
    {
        $product->update(['sku' => null]);
        $product->delete();

        return back()->with('status', __('Product deleted.'));
    }

    /* ---------- Orders and payments ---------- */

    public function orders(Request $request)
    {
        return Inertia::render('Seller/Orders', ['orders' => $this->orderList($request, Order::query()), 'filters' => (object) $request->only(['q', 'status']), 'base' => '/admin']);
    }

    public function order(Order $order)
    {
        return Inertia::render('Seller/Order', ['order' => $order->load(['checkout', 'items.product:id,slug', 'vendor:id,shop_name', 'user:id,name,email,phone']), 'base' => '/admin']);
    }

    public function updateOrder(Request $request, Order $order)
    {
        return $this->moveOrder($request, $order);
    }

    public function returnOrder(Request $request, Order $order)
    {
        return $this->answerReturn($request, $order);
    }

    public function refunded(Order $order)
    {
        abort_unless($order->refund_status === 'due', 422);
        $order->update(['refund_status' => 'done']);
        $order->user->notify(new Notice('Refund sent for :order', '৳'.number_format((float) $order->total, 2), "/account/orders/{$order->id}", ['order' => $order->order_number]));

        return back()->with('status', __('Marked as refunded.'));
    }

    public function payments(Request $request)
    {
        return Inertia::render('Admin/Payments', [
            'payments' => Checkout::where('payment_method', '!=', 'cod')->where('payment_status', $request->query('status', 'pending'))
                ->withCount('orders')->latest('id')->paginate(20)->withQueryString(),
            'status' => $request->query('status', 'pending'),
        ]);
    }

    public function verifyPayment(Request $request, Checkout $checkout)
    {
        $ok = $request->validate(['ok' => 'required|boolean'])['ok'];
        Orders::verifyPayment($checkout, (bool) $ok);

        return back()->with('status', $ok ? __('Payment verified. The shops can ship now.') : __('Payment refused and the orders were cancelled.'));
    }

    /* ---------- Withdrawals ---------- */

    public function withdrawals(Request $request)
    {
        return Inertia::render('Admin/Withdrawals', [
            'withdrawals' => Withdrawal::with('vendor:id,shop_name')->where('status', $request->query('status', 'pending'))->latest('id')->paginate(20)->withQueryString(),
            'status' => $request->query('status', 'pending'),
            'methods' => config('marketplace.payout_methods'),
        ]);
    }

    public function processWithdrawal(Request $request, Withdrawal $withdrawal)
    {
        $data = $request->validate(['status' => 'required|in:paid,rejected', 'note' => 'required|string|max:200'], ['note.required' => __('Add the transaction ID, or the reason for refusing.')]);

        DB::transaction(function () use ($withdrawal, $data) {
            $locked = Withdrawal::lockForUpdate()->findOrFail($withdrawal->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['note' => __('This withdrawal was already handled.')]);
            }

            $locked->update([...$data, 'processed_at' => now()]);

            if ($data['status'] === 'rejected') {
                $locked->vendor->transactions()->create(['type' => 'withdrawal', 'amount' => $locked->amount, 'note' => 'Withdrawal refused: '.$data['note']]);
            }
        });

        $withdrawal->vendor->user->notify(new Notice("Withdrawal {$data['status']}", '৳'.number_format($withdrawal->amount, 2).' · '.$data['note'], '/seller/wallet'));

        return back()->with('status', __("Withdrawal marked as {$data['status']}."));
    }

    /* ---------- Coupons ---------- */

    public function coupons()
    {
        return Inertia::render('Seller/Coupons', ['coupons' => Coupon::with('vendor:id,shop_name')->latest('id')->paginate(20), 'base' => '/admin/coupons']);
    }

    public function storeCoupon(Request $request)
    {
        return $this->saveCoupon($request, new Coupon);
    }

    public function updateCoupon(Request $request, Coupon $coupon)
    {
        return $this->saveCoupon($request, $coupon);
    }

    public function deleteCoupon(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('status', __('Coupon deleted.'));
    }

    /* ---------- Commission report ---------- */

    public function report(Request $request)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();

        $rows = Order::where('orders.status', 'completed')->whereBetween('completed_at', [$from, $to])
            ->join('vendors', 'vendors.id', '=', 'orders.vendor_id')->groupBy('vendors.id', 'vendors.shop_name')
            ->selectRaw('vendors.id, vendors.shop_name, count(*) as orders, sum(orders.subtotal) as subtotal, sum(orders.seller_discount) as seller_discount, sum(orders.platform_discount) as platform_discount, sum(orders.commission_amount) as commission, sum(orders.vendor_earning) as earning')
            ->orderByDesc('commission')->toBase()->get();

        if ($request->boolean('csv')) {
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\u{FEFF}"); // lets Excel read Bangla names
                fputcsv($out, array_map('__', ['Shop', 'Orders', 'Sales', 'Shop discounts', 'Site discounts', 'Commission', 'Shop earns']), escape: '');
                foreach ($rows as $r) {
                    // A leading = + - @ would run as a formula in Excel
                    $name = preg_match('/^[=+\-@\t\r]/', $r->shop_name) ? "'".$r->shop_name : $r->shop_name;
                    fputcsv($out, [$name, $r->orders, $r->subtotal, $r->seller_discount, $r->platform_discount, $r->commission, $r->earning], escape: '');
                }
                fclose($out);
            }, "commission-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return Inertia::render('Admin/Report', ['rows' => $rows, 'from' => $from->toDateString(), 'to' => $to->toDateString()]);
    }
}
