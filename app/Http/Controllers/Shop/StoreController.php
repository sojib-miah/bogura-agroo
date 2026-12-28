<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Cart;
use App\Services\Guide;
use App\Services\Text;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StoreController extends Controller
{
    public function home()
    {
        $cards = fn ($query, int $n = 12) => $query->visible()->forCard()->limit($n)->get()->map->toCard();

        $shops = Vendor::approved()->withCount(['products' => fn ($q) => $q->where('status', 'active')->where('is_approved', true)])
            ->orderByDesc('is_featured')->orderByDesc('rating')->orderBy('id')->limit(12)->get();
        $flash = Product::visible()->forCard()->flash()->inStock()->orderBy('special_price_end')->limit(12)->get();

        return Inertia::render('Shop/Home', [
            'banners' => Banner::where('is_active', true)->orderBy('sort_order')->get(['id', 'title', 'subtitle', 'image', 'link']),
            'shops' => $shops->map(fn ($v) => $v->toCard()),
            'flash' => $flash->map->toCard(),
            'flashEnds' => $flash->first()?->special_price_end,
            'coupons' => Coupon::shown()->whereNull('vendor_id')->get(),
            'viewed' => $this->viewed(),
            'deals' => $cards(Product::whereRaw('(compare_price > price or '.Product::priceSql().' < price)')->inStock()->latest('id')),
            'featured' => $cards(Product::where('is_featured', true)->latest('id')),
            'best' => $cards(Product::orderByDesc('sales_count')->orderByDesc('rating')->orderByDesc('id')),
            'fresh' => $cards(Product::latest('id')),
            'brands' => Brand::active()->orderByDesc('is_featured')->orderBy('name')->limit(12)->get(['id', 'name', 'slug', 'logo']),
        ]);
    }

    /** Products this visitor opened lately, newest first. */
    private function viewed(?int $except = null)
    {
        $ids = array_slice(array_values(array_diff(array_reverse(session('viewed', [])), [$except])), 0, 6);

        return $ids ? Product::visible()->forCard()->whereIn('products.id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values()->map->toCard() : [];
    }

    public function products(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100', 'category' => 'nullable|string', 'brand' => 'nullable|string', 'shop' => 'nullable|string',
            'min' => 'nullable|numeric|min:0', 'max' => 'nullable|numeric|min:0', 'rating' => 'nullable|integer|between:1,5',
            'stock' => 'nullable|boolean', 'deals' => 'nullable|boolean', 'free' => 'nullable|boolean', 'district' => 'nullable|string',
            'spec' => 'nullable|array|max:6', 'spec.*' => 'nullable|string|max:300',
            'sort' => 'nullable|in:new,price,price-desc,popular,rating',
        ]);

        $category = isset($f['category']) ? Category::active()->where('slug', $f['category'])->with('parent:id,name,slug')->first() : null;
        $shop = isset($f['shop']) ? Vendor::approved()->where('slug', $f['shop'])->first() : null;
        $details = $category ? Product::visible()->whereIn('category_id', $this->withChildren($category))->whereNotNull('specs')->latest('id')->limit(2000)->get(['id', 'specs']) : collect();
        $f['ids'] = $this->matching($details, array_filter($f['spec'] ?? []));

        return Inertia::render('Shop/Products', [
            'products' => $this->listing($f, $category, $shop),
            'filters' => (object) array_filter([...$f, 'ids' => null], fn ($v) => $v !== null && $v !== []),
            'facets' => $this->facets($details),
            'category' => $category?->only(['id', 'name', 'slug', 'description', 'parent']),
            'brands' => Brand::active()->whereHas('products', fn ($q) => $q->visible()
                ->when($category, fn ($q) => $q->whereIn('category_id', $this->withChildren($category))))->orderBy('name')->get(['name', 'slug']),
            'districts' => Vendor::approved()->whereNotNull('district')->distinct()->orderBy('district')->pluck('district'),
        ]);
    }

    /** Details shared by this category's products, as filters: name => values. Only the ones that tell products apart. */
    private function facets($products)
    {
        return $products->flatMap->specs->groupBy(fn ($s) => trim($s['name']))
            ->map(fn ($rows) => $rows->map(fn ($s) => trim($s['value']))->countBy()->sortDesc())
            ->filter(fn ($values) => $values->count() > 1 && $values->count() <= 20)
            ->sortByDesc(fn ($values) => $values->sum())->take(6)
            ->map(fn ($values) => $values->keys()->map(fn ($v) => (string) $v)->sort(SORT_NATURAL)->values());
    }

    /** Ids of the products that have every chosen detail, or null when none is chosen. */
    private function matching($products, array $wanted): ?array
    {
        return $wanted ? $products->filter(fn ($p) => collect($wanted)->every(fn ($value, $name) => collect($p->specs)
            ->contains(fn ($s) => trim($s['name']) === (string) $name && trim($s['value']) === $value)))->pluck('id')->all() : null;
    }

    private function withChildren(Category $category)
    {
        return Category::where('parent_id', $category->id)->pluck('id')->push($category->id);
    }

    private function listing(array $f, ?Category $category = null, ?Vendor $shop = null)
    {
        $price = Product::priceSql();
        // The price limits are cast to numbers and written inline: SQLite compares bound values as text
        $on = fn (string $key) => filled($f[$key] ?? null) && $f[$key];

        return Product::visible()->forCard()
            ->when($f['q'] ?? null, fn ($q, $term) => $this->search($q, $term))
            ->when(isset($f['category']), fn ($q) => $q->whereIn('category_id', $category ? $this->withChildren($category) : []))
            ->when(isset($f['shop']), fn ($q) => $q->where('vendor_id', $shop?->id ?? 0))
            ->when(isset($f['ids']), fn ($q) => $q->whereIn('products.id', $f['ids']))
            ->when($f['brand'] ?? null, fn ($q, $slug) => $q->whereHas('brand', fn ($b) => $b->where('slug', $slug)))
            ->when($f['district'] ?? null, fn ($q, $d) => $q->whereHas('vendor', fn ($v) => $v->where('district', $d)))
            ->when(isset($f['min']), fn ($q) => $q->whereRaw("$price >= ".(float) $f['min']))
            ->when(isset($f['max']), fn ($q) => $q->whereRaw("$price <= ".(float) $f['max']))
            ->when($f['rating'] ?? null, fn ($q, $r) => $q->where('rating', '>=', $r))
            ->when($on('stock'), fn ($q) => $q->inStock())
            ->when($on('free'), fn ($q) => $q->where('free_shipping', true))
            ->when($on('deals'), fn ($q) => $q->whereRaw("(compare_price > price or $price < price)"))
            ->when(true, fn ($q) => match ($f['sort'] ?? 'new') {
                'price' => $q->orderByRaw($price),
                'price-desc' => $q->orderByRaw("$price desc"),
                'popular' => $q->orderByDesc('sales_count')->orderByDesc('views_count'),
                'rating' => $q->orderByDesc('rating')->orderByDesc('reviews_count'),
                default => $q,
            })->orderByDesc('id')
            ->paginate(24)->withQueryString()->through(fn ($p) => $p->toCard());
    }

    /** Every word has to appear somewhere: in the name, codes, brand, category or shop. */
    private function search($query, string $term)
    {
        foreach (array_slice(preg_split('/\s+/u', trim($term)), 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('short_description', 'like', $like)
                ->orWhere('sku', 'like', $like)->orWhere('model_number', 'like', $like)->orWhere('meta_keywords', 'like', $like)
                ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like))
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('vendor', fn ($v) => $v->where('shop_name', 'like', $like)));
        }

        return $query;
    }

    public function suggest(Request $request)
    {
        $term = mb_substr(trim((string) $request->query('q')), 0, 60);

        return mb_strlen($term) < 2 ? [] : $this->search(Product::visible()->forCard(), $term)
            ->orderByDesc('sales_count')->limit(6)->get()->map->toCard();
    }

    public function product(Request $request, string $slug)
    {
        $product = Product::visible()->where('slug', $slug)
            ->with(['vendor', 'category.parent', 'brand:id,name,slug', 'images:id,product_id,path', 'variants'])->firstOrFail();

        // Count one view per visitor session
        if (! in_array($product->id, session('viewed', []), true)) {
            session()->push('viewed', $product->id);
            Product::withoutTimestamps(fn () => $product->increment('views_count'));
        }

        $user = $request->user();
        $summary = $product->meta_description ?: mb_substr(trim(strip_tags((string) ($product->short_description ?: Text::html($product->description)))), 0, 160);

        return Inertia::render('Shop/Product', [
            'product' => [
                ...$product->only(['id', 'name', 'slug', 'short_description', 'unit', 'sku', 'part_no', 'product_code', 'barcode', 'model_number', 'hsn_code', 'weight', 'length', 'width', 'height',
                    'free_shipping', 'shipping_cost', 'tax_rate', 'tax_included', 'warranty_type', 'warranty_duration', 'warranty_details', 'video_url', 'is_returnable', 'return_days', 'specs',
                    'rating', 'reviews_count', 'sales_count', 'views_count', 'stock_quantity', 'manage_stock', 'thumbnail', 'meta_title', 'is_new', 'is_best_seller']),
                'price' => $product->effective_price,
                'was' => $product->was_price,
                'off' => $product->discount_percent,
                'sale_ends' => $product->on_special ? $product->special_price_end : null,
                'stock' => $product->stock_status,
                'html' => $product->description === $product->short_description ? '' : Text::html($product->description),
                'images' => $product->images->pluck('path')->prepend($product->thumbnail)->filter()->unique()->values(),
                'category' => $product->category?->only(['name', 'slug', 'icon', 'parent']),
                'brand' => $product->brand,
                'variants' => $product->variants->map(fn ($v) => [
                    'id' => $v->id, 'name' => $v->name, 'price' => $v->price ?: $product->effective_price, 'available' => Cart::available($product, $v),
                ]),
            ],
            'shop' => [...$product->vendor->loadCount('products')->toCard(), 'mine' => $product->vendor->user_id === $user?->id],
            'shipping' => ['inside' => (float) SiteSetting::get('shipping_inside'), 'outside' => (float) SiteSetting::get('shipping_outside')],
            'reviews' => $product->reviews()->where('is_visible', true)->with('user:id,name')->latest()->limit(20)->get(['id', 'user_id', 'rating', 'comment', 'reply', 'created_at']),
            'breakdown' => $product->reviews()->where('is_visible', true)->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating'),
            'questions' => $product->questions()->whereNotNull('answer')->with('user:id,name')->latest()->limit(10)->get(['id', 'user_id', 'question', 'answer']),
            'following' => (bool) $user?->following()->whereKey($product->vendor_id)->exists(),
            'waiting' => (bool) $user?->stockAlerts()->whereKey($product->id)->exists(),
            'coupons' => Coupon::shown()->where(fn ($q) => $q->whereNull('vendor_id')->orWhere('vendor_id', $product->vendor_id))->get(),
            'viewed' => $this->viewed($product->id),
            'wished' => (bool) $user?->wishlist()->whereKey($product->id)->exists(),
            'related' => Product::visible()->forCard()->where('category_id', $product->category_id)->whereKeyNot($product->id)->orderByDesc('sales_count')->limit(6)->get()->map->toCard(),
        ])->withViewData(['meta' => [
            'title' => $product->meta_title ?: $product->name,
            'description' => $summary,
            'image' => $product->thumbnail ? asset('storage/'.$product->thumbnail) : null,
        ]]);
    }

    public function shops(Request $request)
    {
        return Inertia::render('Shop/Shops', [
            'shops' => Vendor::approved()->withCount(['products' => fn ($q) => $q->where('status', 'active')->where('is_approved', true)])
                ->when($request->q, fn ($q, $t) => $q->where('shop_name', 'like', '%'.addcslashes($t, '%_\\').'%'))
                ->when($request->district, fn ($q, $d) => $q->where('district', $d))
                ->orderByDesc('is_featured')->orderByDesc('rating')->orderBy('shop_name')
                ->paginate(24)->withQueryString()->through(fn ($v) => $v->toCard()),
            'districts' => Vendor::approved()->whereNotNull('district')->distinct()->orderBy('district')->pluck('district'),
            'filters' => (object) $request->only(['q', 'district']),
        ]);
    }

    public function shop(Request $request, string $slug)
    {
        $shop = Vendor::approved()->where('slug', $slug)->withCount(['products' => fn ($q) => $q->where('status', 'active')->where('is_approved', true)])->firstOrFail();
        $f = array_filter($request->validate(['q' => 'nullable|string|max:100', 'sort' => 'nullable|in:new,price,price-desc,popular,rating', 'category' => 'nullable|string']), fn ($v) => $v !== null);
        $category = isset($f['category']) ? Category::where('slug', $f['category'])->first() : null;

        return Inertia::render('Shop/Shop', [
            'shop' => [
                ...$shop->loadCount('followers')->toCard(),
                ...$shop->only(['banner', 'phone', 'email', 'website', 'full_address']),
                'html' => Text::html($shop->description),
                'since' => $shop->created_at,
                'followers' => $shop->followers_count,
                'mine' => $shop->user_id === $request->user()?->id,
            ],
            'following' => (bool) $request->user()?->following()->whereKey($shop->id)->exists(),
            'coupons' => Coupon::shown()->where('vendor_id', $shop->id)->get(),
            'products' => $this->listing([...$f, 'shop' => $slug], $category, $shop),
            'shopCategories' => Category::whereHas('products', fn ($q) => $q->visible()->where('vendor_id', $shop->id))->orderBy('name')->get(['name', 'slug']),
            'filters' => (object) $f,
        ])->withViewData(['meta' => ['title' => $shop->meta_title ?: $shop->shop_name, 'description' => $shop->meta_description, 'image' => $shop->logo ? asset('storage/'.$shop->logo) : null]]);
    }

    public function compare(Request $request)
    {
        $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', (string) $request->query('ids'))))), 0, 4);
        $products = Product::visible()->with(['vendor:id,shop_name,slug,district', 'category:id,name,icon', 'brand:id,name'])->withCount('variants')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids))->values();

        return Inertia::render('Shop/Compare', ['products' => $products->map(fn ($p) => [
            ...$p->toCard(),
            'facts' => [
                __('Brand') => $p->brand?->name,
                __('Category') => $p->category?->name,
                __('Model') => $p->model_number,
                __('Warranty') => $p->warranty_duration,
                __('Returns') => $p->is_returnable ? __('Within :n days', ['n' => Text::num($p->return_days ?: 7)]) : __('Not accepted'),
                __('Delivery') => $p->free_shipping ? __('Free') : null,
                __('Ships from') => $p->vendor?->district ? __($p->vendor->district) : null,
                ...collect($p->specs)->mapWithKeys(fn ($s) => [trim($s['name']) => $s['value']])->all(),
            ],
        ])]);
    }

    /** The page reloads fully after this, because the whole interface changes. */
    public function language(string $lang)
    {
        return back(fallback: '/')->withCookie(cookie()->forever('lang', $lang));
    }

    public function help(string $guide = 'customer')
    {
        return Inertia::render('Shop/Help', ['guide' => Guide::read($guide), 'which' => $guide]);
    }

    /** Lets phones install the site like an app. */
    public function manifest()
    {
        $site = SiteSetting::values();
        $icon = $site['favicon'] ? asset('storage/'.$site['favicon']) : asset('favicon.svg');

        return response()->json([
            'name' => $site['name'], 'short_name' => $site['name'], 'description' => __($site['tagline']), 'start_url' => '/', 'display' => 'standalone',
            'background_color' => '#f2f6f5', 'theme_color' => '#0b5a43', 'icons' => [['src' => $icon, 'sizes' => 'any']],
        ], options: JSON_UNESCAPED_SLASHES)->header('Content-Type', 'application/manifest+json');
    }

    public function page(string $page)
    {
        return Inertia::render('Shop/Page', [
            'title' => __(['about' => 'About us', 'terms' => 'Terms of service', 'privacy' => 'Privacy policy', 'returns' => 'Returns and refunds'][$page]),
            'name' => $page,
            'text' => Guide::page($page),
            'stats' => $page !== 'about' ? null : [
                'shops' => Vendor::approved()->count(),
                'products' => Product::visible()->count(),
                'districts' => Vendor::approved()->whereNotNull('district')->distinct()->count('district'),
            ],
        ]);
    }

    public function contact()
    {
        return Inertia::render('Shop/Contact');
    }

    public function sendContact(Request $request)
    {
        ContactMessage::create($request->validate([
            'name' => 'required|string|max:100', 'contact' => 'required|string|max:150',
            'subject' => 'nullable|string|max:150', 'message' => 'required|string|max:3000',
        ]));

        return back()->with('status', __('Message sent. We will get back to you soon.'));
    }

    /** Look up a parcel without logging in: the order number and the phone number must both match. */
    public function track(Request $request)
    {
        $order = null;

        if ($request->filled('order')) {
            $phone = User::normalizePhone($request->phone);
            $order = $phone ? Order::where('order_number', mb_strtoupper(trim($request->order)))
                ->whereHas('checkout', fn ($q) => $q->where('phone', $phone))->with('vendor:id,shop_name')->first() : null;
        }

        return Inertia::render('Shop/Track', [
            'filters' => (object) $request->only(['order', 'phone']),
            'searched' => $request->filled('order'),
            'order' => $order ? [...$order->only(['order_number', 'status', 'courier', 'tracking_no', 'created_at', 'shipped_at', 'completed_at', 'total']), 'shop' => $order->vendor->shop_name] : null,
        ]);
    }

    /** The upazilas, unions, city corporations and pouroshovas of one district, for the address form. */
    public function areas(Request $request)
    {
        $district = $request->query('district');

        return response()->json(Area::inside(is_string($district) ? $district : ''));
    }

    public function sell(Request $request)
    {
        if ($request->user()?->vendor) {
            return redirect('/seller');
        }

        return Inertia::render('Shop/Sell', [
            'rate' => (float) SiteSetting::get('commission_rate'),
            'districts' => Area::districts(),
        ]);
    }

    /** A customer who is already logged in opens a shop with the same account. */
    public function openShop(Request $request)
    {
        abort_if($request->user()->vendor, 409);
        $request->validate(AuthController::shopRules($request));
        AuthController::openShop($request->user(), $request);
        $request->user()->assignRole('vendor');

        return redirect('/seller')->with('status', __('Your shop is open. Finish its details and add your first product.'));
    }

    public function sitemap()
    {
        $urls = collect([url('/'), url('/products'), url('/shops'), url('/help'), url('/contact'), ...array_map(fn ($p) => url("/page/$p"), ['about', 'returns', 'terms', 'privacy'])])
            ->concat(Category::active()->pluck('slug')->map(fn ($s) => url('/products?category='.$s)))
            ->concat(Vendor::approved()->pluck('slug')->map(fn ($s) => url('/shop/'.$s)))
            ->concat(Product::visible()->latest('id')->limit(20000)->pluck('slug')->map(fn ($s) => url('/product/'.$s)));

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls->map(fn ($u) => '<url><loc>'.e($u).'</loc></url>')->implode('').'</urlset>')->header('Content-Type', 'application/xml');
    }
}
