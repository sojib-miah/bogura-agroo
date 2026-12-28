<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use App\Notifications\Notice;
use App\Services\Orders;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait HandlesOrders
{
    protected function orderList(Request $request, $query)
    {
        return $query->with(['checkout:id,number,name,phone,district,payment_method,payment_status', 'vendor:id,shop_name'])->withCount('items')
            ->when($request->status, fn ($q, $s) => match ($s) {
                'returns' => $q->where('return_status', 'requested'),
                'refunds' => $q->where('refund_status', 'due'),
                default => $q->where('status', $s),
            })
            ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('order_number', 'like', "%$t%")
                ->orWhereHas('checkout', fn ($c) => $c->where('phone', 'like', "%$t%")->orWhere('name', 'like', "%$t%")->orWhere('number', 'like', "%$t%"))))
            ->latest('id')->paginate(20)->withQueryString();
    }

    protected function moveOrder(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:processing,shipped,completed,cancelled',
            'courier' => 'nullable|string|max:100', 'tracking_no' => 'nullable|string|max:100',
            'cancel_reason' => 'required_if:status,cancelled|nullable|string|max:200',
        ], ['cancel_reason.required_if' => __('Tell the customer why it is cancelled.')]);

        Orders::move($order, $data['status'], array_filter(collect($data)->except('status')->all()));

        return back()->with('status', __('Order :order updated.', ['order' => $order->order_number]));
    }

    protected function answerReturn(Request $request, Order $order)
    {
        $accept = $request->validate(['accept' => 'required|boolean'])['accept'];

        if ($order->return_status !== 'requested') {
            throw ValidationException::withMessages(['status' => __('There is no open return request on this order.')]);
        }

        if ($accept) {
            Orders::move($order, 'returned');
        } else {
            $order->update(['return_status' => 'rejected']);
            $order->user->notify(new Notice('Return declined for :order', 'Contact the shop if you have questions.', "/account/orders/{$order->id}", ['order' => $order->order_number]));
        }

        return back()->with('status', $accept ? __('Return accepted. The items are back in stock.') : __('Return declined.'));
    }
}
