<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Guide;
use App\Services\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** Catalogue, content, people and settings. */
class SystemController extends Controller
{
    private const IMAGE = 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120';

    private const CORE_ROLES = ['sup_admin', 'admin', 'sub_admin', 'vendor', 'user'];

    private function slug(string $model, string $name): string
    {
        $base = Str::slug($name) ?: Str::lower(Str::random(8));

        return $model::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(4)) : $base;
    }

    /* ---------- Categories ---------- */

    public function categories(Request $request)
    {
        return Inertia::render('Admin/Categories', [
            'categories' => Category::with('parent:id,name')->withCount('products')
                ->when($request->q, fn ($q, $t) => $q->where('name', 'like', "%$t%"))
                ->orderBy('sort_order')->orderBy('name')->paginate(30)->withQueryString()->through(fn ($c) => $c->makeVisible('commission_rate')),
            'parents' => Category::root()->orderBy('name')->get(['id', 'name']),
            'filters' => (object) $request->only('q'),
            'rate' => (float) SiteSetting::get('commission_rate'),
        ]);
    }

    public function saveCategory(Request $request, ?Category $category = null)
    {
        $category ??= new Category;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($category)],
            'description' => 'nullable|string|max:1000', 'icon' => 'nullable|string|max:40',
            // Two levels only: a parent must itself be a top category
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn([$category->id ?? 0])],
            'sort_order' => 'nullable|integer|min:0', 'commission_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean', 'is_featured' => 'boolean', 'image' => self::IMAGE,
            'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500',
        ]);

        if (($data['parent_id'] ?? null) && $category->exists && $category->children()->exists()) {
            throw ValidationException::withMessages(['parent_id' => __('This category has its own subcategories, so it has to stay at the top.')]);
        }

        $data['sort_order'] ??= 0;
        $data['image'] = Images::replace($request->file('image'), $category->image, 'categories', 600);
        $data['slug'] = $category->slug ?? $this->slug(Category::class, $data['name']);
        $category->fill($data)->save();

        return back()->with('status', __('Category :name saved.', ['name' => $category->name]));
    }

    public function deleteCategory(Category $category)
    {
        if ($category->products()->withTrashed()->exists() || $category->children()->exists()) {
            return back()->with('error', __('This category still has products or subcategories. Turn it off instead.'));
        }

        Images::delete($category->image);
        $category->delete();

        return back()->with('status', __('Category deleted.'));
    }

    /* ---------- Brands ---------- */

    public function brands(Request $request)
    {
        return Inertia::render('Admin/Brands', [
            'brands' => Brand::withCount('products')->when($request->q, fn ($q, $t) => $q->where('name', 'like', "%$t%"))->orderBy('name')->paginate(30)->withQueryString(),
            'filters' => (object) $request->only('q'),
        ]);
    }

    public function saveBrand(Request $request, ?Brand $brand = null)
    {
        $brand ??= new Brand;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('brands')->ignore($brand)],
            'description' => 'nullable|string|max:1000', 'is_active' => 'boolean', 'is_featured' => 'boolean', 'logo' => self::IMAGE,
            'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500',
        ]);
        $data['logo'] = Images::replace($request->file('logo'), $brand->logo, 'brands', 300);
        $data['slug'] = $brand->slug ?? $this->slug(Brand::class, $data['name']);
        $brand->fill($data)->save();

        return back()->with('status', __('Brand :name saved.', ['name' => $brand->name]));
    }

    public function deleteBrand(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->with('error', __('This brand still has products. Turn it off instead.'));
        }

        Images::delete($brand->logo);
        $brand->delete();

        return back()->with('status', __('Brand deleted.'));
    }

    /* ---------- Content ---------- */

    public function banners()
    {
        return Inertia::render('Admin/Banners', ['banners' => Banner::orderBy('sort_order')->get()]);
    }

    public function saveBanner(Request $request, ?Banner $banner = null)
    {
        $banner ??= new Banner;
        $data = $request->validate([
            'title' => 'required|string|max:120', 'subtitle' => 'nullable|string|max:200',
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://)#'],
            'sort_order' => 'nullable|integer|min:0', 'is_active' => 'boolean', 'image' => self::IMAGE,
        ], ['link.regex' => __('Start the link with / for a page on this site, or https:// for another site.')]);
        $data['sort_order'] ??= 0;
        $data['image'] = Images::replace($request->file('image'), $banner->image, 'banners', 1600);
        $banner->fill($data)->save();

        return back()->with('status', __('Banner saved.'));
    }

    public function deleteBanner(Banner $banner)
    {
        Images::delete($banner->image);
        $banner->delete();

        return back()->with('status', __('Banner deleted.'));
    }

    public function messages()
    {
        return Inertia::render('Admin/Messages', ['messages' => ContactMessage::orderBy('is_read')->latest('id')->paginate(20)]);
    }

    public function readMessage(ContactMessage $message)
    {
        $message->update(['is_read' => ! $message->is_read]);

        return back();
    }

    public function deleteMessage(ContactMessage $message)
    {
        $message->delete();

        return back()->with('status', __('Message deleted.'));
    }

    public function reviews()
    {
        return Inertia::render('Admin/Reviews', ['reviews' => Review::with(['product:id,name,slug', 'user:id,name', 'vendor:id,shop_name'])->latest('id')->paginate(20)]);
    }

    public function toggleReview(Review $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);
        $review->refreshAverages();

        return back()->with('status', $review->is_visible ? __('Review is visible again.') : __('Review hidden.'));
    }

    /* ---------- Users ---------- */

    /** Admins may only hand out, or touch people with, roles that are not stronger than their own. */
    private function guardRole(Request $request, ?string $role): void
    {
        $me = $request->user();

        if (! $role || in_array($role, ['user', 'vendor'], true) || $me->hasRole('sup_admin')) {
            return;
        }

        $extra = Role::findByName($role)->permissions->pluck('name')->diff($me->getAllPermissions()->pluck('name'));
        abort_if($role === 'sup_admin' || $extra->isNotEmpty(), 403);
    }

    public function users(Request $request)
    {
        return Inertia::render('Admin/Users', [
            'users' => User::with(['roles:id,name', 'vendor:id,user_id,shop_name'])->withCount('orders')
                ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")->orWhere('phone', 'like', "%$t%")))
                ->when($request->role, fn ($q, $r) => $q->whereHas('roles', fn ($x) => $x->where('name', $r)))
                ->latest('id')->paginate(20)->withQueryString(),
            'roles' => Role::orderBy('id')->pluck('name'),
            'filters' => (object) $request->only(['q', 'role']),
        ]);
    }

    public function saveUser(Request $request, ?User $user = null)
    {
        $user ??= new User;
        $current = $user->exists ? $user->getRoleNames()->first() : null;
        $this->guardRole($request, $current);
        $this->guardRole($request, $request->role);

        $request->merge([
            'email' => $request->email ? mb_strtolower(trim($request->email)) : null,
            'phone' => $request->phone ? (User::normalizePhone($request->phone) ?? $request->phone) : null,
        ]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'required_without:email', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users')->ignore($user)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:6'],
            'role' => 'required|exists:roles,name', 'is_active' => 'boolean',
        ], ['phone.regex' => __('Enter an 11-digit mobile number, like 01712345678.')]);

        if ($user->is($request->user()) && ($data['role'] !== $current || ! $request->boolean('is_active', true))) {
            throw ValidationException::withMessages(['role' => __('You cannot change your own role or block yourself.')]);
        }

        if ($data['role'] === 'vendor' && ! $user->vendor) {
            throw ValidationException::withMessages(['role' => __('This person has no shop yet. They become a seller when they open one from the Sell page.')]);
        }

        $user->fill(collect($data)->except(['role', 'password'])->all());
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }
        $user->save();
        $user->syncRoles([$data['role']]);

        return back()->with('status', __(':name saved.', ['name' => $user->name]));
    }

    public function deleteUser(Request $request, User $user)
    {
        $this->guardRole($request, $user->getRoleNames()->first());

        if ($user->is($request->user())) {
            return back()->with('error', __('You cannot delete your own account.'));
        }

        if ($user->orders()->exists() || $user->vendor) {
            return back()->with('error', __('This person has orders or a shop. Block the account instead.'));
        }

        $user->delete();

        return back()->with('status', __('User deleted.'));
    }

    /* ---------- Roles and permissions ---------- */

    public function roles()
    {
        return Inertia::render('Admin/Roles', [
            'roles' => Role::with('permissions:id,name')->withCount('users')->orderBy('id')->get(['id', 'name', 'guard_name']),
            'permissions' => Permission::orderBy('id')->get(['id', 'name']),
            'core' => self::CORE_ROLES,
        ]);
    }

    public function saveRole(Request $request, ?Role $role = null)
    {
        $this->guardRole($request, $role?->name);
        abort_if($role?->name === 'sup_admin', 403, __('The super admin always has every permission.'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles')->ignore($role)],
            'permissions' => 'array', 'permissions.*' => 'exists:permissions,name',
        ]);

        // Nobody can grant a permission they do not have
        abort_if(collect($data['permissions'] ?? [])->contains(fn ($p) => ! $request->user()->can($p)), 403);

        if ($role) {
            $role->update(in_array($role->name, self::CORE_ROLES, true) ? [] : ['name' => $data['name']]);
        } else {
            $role = Role::create(['name' => $data['name']]);
        }
        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('status', __('Role :name saved.', ['name' => $role->name]));
    }

    public function deleteRole(Request $request, Role $role)
    {
        $this->guardRole($request, $role->name);

        if (in_array($role->name, self::CORE_ROLES, true) || $role->users()->exists()) {
            return back()->with('error', __('Built-in roles and roles that people still have cannot be deleted.'));
        }

        $role->delete();

        return back()->with('status', __('Role deleted.'));
    }

    public function savePermission(Request $request, ?Permission $permission = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('permissions')->ignore($permission)]]);
        $permission ? $permission->update($data) : Permission::create($data);

        return back()->with('status', __('Permission saved.'));
    }

    public function deletePermission(Permission $permission)
    {
        $permission->delete();

        return back()->with('status', __('Permission deleted.'));
    }

    /* ---------- Help ---------- */

    public function help()
    {
        return Inertia::render('Admin/Help', ['guide' => Guide::read('admin')]);
    }

    /* ---------- Settings ---------- */

    public function settings()
    {
        return Inertia::render('Admin/Settings', [
            'settings' => SiteSetting::values(),
            'ready' => collect(['about', 'returns', 'terms', 'privacy'])->mapWithKeys(fn ($p) => ["page_$p" => Guide::ready($p)]),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $text = 'nullable|string|max:255';
        $number = 'nullable|string|max:20';

        $data = $request->validate([
            'name' => 'required|string|max:80', 'tagline' => $text, 'phone' => $text, 'email' => 'nullable|email', 'address' => $text,
            'notice' => $text, 'notice_link' => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://)#'],
            'facebook' => 'nullable|url:http,https', 'whatsapp' => $number,
            'commission_rate' => 'required|numeric|min:0|max:100',
            'vendor_auto_approve' => 'boolean', 'product_auto_approve' => 'boolean',
            'cod_collector' => 'required|in:platform,seller',
            'shipping_inside' => 'required|numeric|min:0', 'shipping_outside' => 'required|numeric|min:0', 'min_withdrawal' => 'required|numeric|min:1',
            'pay_cod' => 'boolean', 'pay_bkash' => $number, 'pay_nagad' => $number, 'pay_rocket' => $number,
            'page_about' => 'nullable|string|max:20000', 'page_terms' => 'nullable|string|max:20000', 'page_privacy' => 'nullable|string|max:20000', 'page_returns' => 'nullable|string|max:20000',
            'logo' => self::IMAGE, 'favicon' => self::IMAGE,
        ], ['notice_link.regex' => __('Start the link with / for a page on this site, or https:// for another site.')]);

        if (! $request->boolean('pay_cod') && blank($data['pay_bkash'] ?? null) && blank($data['pay_nagad'] ?? null) && blank($data['pay_rocket'] ?? null)) {
            throw ValidationException::withMessages(['pay_cod' => __('Keep at least one way to pay.')]);
        }

        $site = SiteSetting::firstOrNew();
        $site->logo = Images::replace($request->file('logo'), $site->logo, 'site', 500);
        $site->favaicon = Images::replace($request->file('favicon'), $site->favaicon, 'site', 128);
        $site->data = [...($site->data ?? []), ...collect($data)->except(['logo', 'favicon'])->map(fn ($v) => $v ?? '')->all()];
        $site->save();

        return back()->with('status', __('Settings saved.'));
    }
}
