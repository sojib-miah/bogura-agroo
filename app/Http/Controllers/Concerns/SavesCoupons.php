<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

trait SavesCoupons
{
    protected function saveCoupon(Request $request, Coupon $coupon)
    {
        $request->merge(['code' => mb_strtoupper(trim((string) $request->code))]);

        $coupon->fill($request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons')->ignore($coupon)],
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'gt:0', ...($request->type === 'percent' ? ['max:100'] : [])],
            'min_order' => 'required|numeric|min:0',
            'max_discount' => 'nullable|numeric|gt:0',
            'usage_limit' => 'nullable|integer|min:1',
            'once_per_user' => 'boolean', 'is_active' => 'boolean', 'is_public' => 'boolean',
            'ends_at' => 'nullable|date',
        ], ['code.regex' => __('Use only letters, numbers, dashes and underscores.')]))->save();

        return back()->with('status', __('Coupon :code saved.', ['code' => $coupon->code]));
    }
}
