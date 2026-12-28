<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The product form is the same for sellers and admins; only the owner and a few flags differ. */
trait SavesProducts
{
    protected function formOptions(): array
    {
        return [
            'categories' => Category::active()->root()->with(['children' => fn ($q) => $q->active()->select('id', 'parent_id', 'name')])->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::active()->orderBy('name')->get(['id', 'name']),
            'units' => config('marketplace.units'),
        ];
    }

    protected function formProduct(Product $product): array
    {
        return $product->load(['images:id,product_id,path', 'variants:id,product_id,name,price,stock_quantity'])->makeVisible('cost_price')->toArray();
    }

    protected function saveProduct(Request $request, Product $product): Product
    {
        $money = 'nullable|numeric|min:0|max:99999999';

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'brand_id' => 'nullable|exists:brands,id',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'unit' => ['required', Rule::in(config('marketplace.units'))],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products')->ignore($product)],
            'part_no' => 'nullable|string|max:100', 'product_code' => 'nullable|string|max:100', 'barcode' => 'nullable|string|max:100',
            'model_number' => 'nullable|string|max:100', 'hsn_code' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:1|max:99999999',
            'compare_price' => $money, 'cost_price' => $money,
            'special_price' => 'nullable|numeric|min:1|lt:price',
            'special_price_start' => 'nullable|date', 'special_price_end' => 'nullable|date|after:special_price_start',
            'tax_rate' => 'nullable|numeric|min:0|max:100', 'tax_included' => 'boolean',
            'stock_quantity' => 'nullable|integer|min:0|max:9999999', 'low_stock_threshold' => 'nullable|integer|min:0',
            'manage_stock' => 'boolean', 'in_stock' => 'boolean', 'backorders' => 'boolean',
            'weight' => 'nullable|numeric|min:0', 'length' => 'nullable|numeric|min:0', 'width' => 'nullable|numeric|min:0', 'height' => 'nullable|numeric|min:0',
            'free_shipping' => 'boolean', 'shipping_cost' => $money,
            'warranty_type' => 'nullable|string|max:50', 'warranty_duration' => 'nullable|string|max:50', 'warranty_details' => 'nullable|string|max:1000',
            'video_url' => 'nullable|url:https|max:255',
            'status' => 'required|in:active,inactive,draft',
            'is_new' => 'boolean', 'is_returnable' => 'boolean', 'return_days' => 'nullable|integer|min:1|max:90',
            'meta_title' => 'nullable|string|max:255', 'meta_description' => 'nullable|string|max:500', 'meta_keywords' => 'nullable|string|max:255',
            'specs' => 'nullable|array|max:40', 'specs.*.name' => 'required|string|max:80', 'specs.*.value' => 'required|string|max:300',
            'variants' => 'nullable|array|max:60', 'variants.*.id' => 'nullable|integer', 'variants.*.name' => 'required|string|max:100|distinct:ignore_case',
            'variants.*.price' => 'nullable|numeric|min:1', 'variants.*.stock_quantity' => 'required|integer|min:0',
            'images' => 'nullable|array|max:8', 'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:6144',
            'keep' => 'nullable|array', 'keep.*' => 'integer',
        ], [
            'special_price.lt' => __('The sale price must be lower than the regular price.'),
            'video_url.url' => __('Use a full link that starts with https://.'),
        ], ['specs.*.name' => __('detail name'), 'specs.*.value' => __('detail value'), 'variants.*.name' => __('option name'), 'variants.*.stock_quantity' => __('option stock'), 'variants.*.price' => __('option price'), 'images.*' => __('photo')]);

        $keep = array_map('intval', $data['keep'] ?? []);
        $uploads = $request->file('images', []);

        if ($product->exists && $product->images()->whereKey($keep)->count() + count($uploads) > 8) {
            throw ValidationException::withMessages(['images' => __('A product can have up to 8 photos.')]);
        }

        $variants = collect($data['variants'] ?? []);
        $fields = collect($data)->except(['variants', 'images', 'keep'])->all();
        $fields['tax_rate'] ??= 0;
        $fields['low_stock_threshold'] ??= 5;
        $fields['stock_quantity'] = $variants->isNotEmpty() ? $variants->sum('stock_quantity') : ($fields['stock_quantity'] ?? 0);

        $paths = array_map(fn ($file) => Images::store($file, 'products'), $uploads);
        $removed = collect();

        try {
            DB::transaction(function () use ($product, $fields, $variants, $keep, $paths, &$removed) {
                if (! $product->exists) {
                    $fields['slug'] = (Str::slug($fields['name']) ?: 'product').'-'.Str::lower(Str::random(6));
                }
                $product->fill($fields)->save();

                $kept = [];
                foreach ($variants as $v) {
                    $values = ['name' => $v['name'], 'price' => $v['price'] ?? null, 'stock_quantity' => $v['stock_quantity']];
                    $row = ($v['id'] ?? null) ? $product->variants()->whereKey($v['id'])->first() : null;
                    $row ? $row->update($values) : $row = $product->variants()->create($values);
                    $kept[] = $row->id;
                }
                $product->variants()->whereKeyNot($kept)->delete();

                $removed = $product->images()->whereKeyNot($keep)->get();
                $product->images()->whereKeyNot($keep)->delete();
                $order = (int) $product->images()->max('sort_order');
                foreach ($paths as $path) {
                    $product->images()->create(['path' => $path, 'sort_order' => ++$order]);
                }
                $product->update(['thumbnail' => $product->images()->first()?->path]);
            });
        } catch (\Throwable $e) {
            array_map(Images::delete(...), $paths);
            throw $e;
        }

        // Past orders show the photo that was bought, so keep any file an order still points to
        $removed->each(fn ($image) => OrderItem::where('thumbnail', $image->path)->exists() ?: Images::delete($image->path));

        return $product;
    }
}
