<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\CashEntry;
use App\Models\Order;
use App\Models\Party;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Withdrawal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A shop's own books. Bills say what was sold or bought, cash entries say what was paid, and dues,
 * profit and money in hand are always worked out from those two, so they cannot drift apart.
 */
class Books
{
    /** Save a counter sale or a purchase with its stock, cost and payment. */
    public static function bill(Vendor $shop, string $type, array $data): Bill
    {
        return DB::transaction(function () use ($shop, $type, $data) {
            $lines = static::lines($shop, $type, $data['items']);
            $subtotal = round($lines->sum('total'), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $extra = round((float) ($data['extra'] ?? 0), 2);

            if ($discount > $subtotal) {
                static::fail('discount', __('The discount is more than the bill.'));
            }

            $total = round($subtotal - $discount + $extra, 2);
            $paid = round((float) ($data['paid'] ?? 0), 2);
            $party = static::party($shop, $type === 'sale' ? 'customer' : 'supplier', $data);

            if ($paid > $total) {
                static::fail('paid', __('This is more than the bill.'));
            }
            if (! $party && $paid < $total) {
                static::fail('party_id', $type === 'sale' ? __('Choose a customer to sell on credit.') : __('Choose a supplier to buy on credit.'));
            }

            $bill = static::create($shop, $type, ['party_id' => $party?->id, 'date' => $data['date'], 'subtotal' => $subtotal, 'discount' => $discount, 'extra' => $extra, 'total' => $total, 'note' => $data['note'] ?? null]);

            foreach ($lines as $line) {
                $bill->items()->create(collect($line)->except('product')->all());

                if ($type === 'purchase' && $line['product']) {
                    // A bill discount or transport changes what each piece really cost
                    static::learnCost($line['product'], $line['quantity'], $subtotal > 0 ? $line['price'] * $total / $subtotal : 0);
                }
                Product::moveStock($line['product_id'], $line['variant_id'], Bill::TYPES[$type][1] * (int) $line['quantity']);
            }

            static::money($bill, $data['account'] ?? 'cash', $type === 'sale' ? $paid : -$paid);

            return $bill;
        }, 3);
    }

    /** Take back all or part of a sale, or send back part of a purchase. $quantities is [item id => how many]. */
    public static function giveBack(Bill $bill, array $quantities, float $refund, string $account, string $date, ?string $note = null): Bill
    {
        return DB::transaction(function () use ($bill, $quantities, $refund, $account, $date, $note) {
            $bill = Bill::lockForUpdate()->findOrFail($bill->id);

            if ($bill->cancelled_at || ! in_array($bill->type, ['sale', 'purchase'], true)) {
                static::fail('items', __('This bill cannot be returned.'));
            }

            $type = $bill->type.'_return';
            $before = static::returned($bill);
            $lines = [];
            $left = 0;

            foreach ($bill->items as $item) {
                $quantity = round((float) ($quantities[$item->id] ?? 0), 3);
                $rest = round($item->quantity - ($before[$item->id] ?? 0), 3);

                if ($quantity > $rest || ($item->product_id && $quantity != (int) $quantity)) {
                    static::fail('items', __('Only :n of :product can be returned.', ['n' => Text::num($rest), 'product' => $item->name]));
                }
                $left += $rest - $quantity;
                if ($quantity > 0) {
                    $lines[] = [...$item->only(['product_id', 'variant_id', 'name', 'variant_name', 'unit', 'price', 'cost']), 'parent_item_id' => $item->id, 'quantity' => $quantity, 'total' => round($item->price * $quantity, 2)];
                }
            }

            if (! $lines) {
                static::fail('items', __('Enter how many come back.'));
            }

            // Goods come back at the price that was really paid for them; the last piece takes what is left of the bill
            $goods = round($bill->subtotal - $bill->discount, 2);
            $open = round($goods - $bill->returns()->sum('total'), 2);
            $gross = round(array_sum(array_column($lines, 'total')), 2);
            $total = $left < 0.0005 ? $open : min($open, round($bill->subtotal > 0 ? $gross * $goods / $bill->subtotal : 0, 2));
            $refund = round($refund, 2);

            if ($refund > $total) {
                static::fail('refund', __('This is more than the returned goods are worth: :amount.', ['amount' => static::taka($total)]));
            }
            if (! $bill->party_id && $refund < $total) {
                static::fail('refund', __('Without a name on the bill, the full :amount has to be paid back.', ['amount' => static::taka($total)]));
            }

            static::stock($lines, Bill::TYPES[$type][1]);
            $return = static::create($bill->vendor, $type, ['party_id' => $bill->party_id, 'parent_id' => $bill->id, 'date' => $date, 'subtotal' => $gross, 'discount' => round($gross - $total, 2), 'total' => $total, 'note' => $note]);
            $return->items()->createMany($lines);
            static::money($return, $account, $bill->type === 'sale' ? -$refund : $refund);

            return $return;
        }, 3);
    }

    /** Undo a bill that was a mistake: its stock and its payment go back, and it stays in the list as cancelled. */
    public static function cancel(Bill $bill): void
    {
        DB::transaction(function () use ($bill) {
            $bill = Bill::lockForUpdate()->findOrFail($bill->id);

            if ($bill->cancelled_at) {
                static::fail('bill', __('This bill is already cancelled.'));
            }
            if ($bill->returns()->exists()) {
                static::fail('bill', __('Something from this bill was returned. Cancel the return first.'));
            }

            static::stock($bill->items->toArray(), -Bill::TYPES[$bill->type][1]);
            $bill->entries()->delete();
            $bill->update(['cancelled_at' => now()]);
        }, 3);
    }

    /** How many of each item came back so far, as [item id => quantity]. */
    public static function returned(Bill $bill): array
    {
        return DB::table('bill_items')->join('bills', 'bills.id', '=', 'bill_items.bill_id')->where('bills.parent_id', $bill->id)->whereNull('bills.cancelled_at')
            ->groupBy('parent_item_id')->selectRaw('parent_item_id, sum(quantity) as n')->pluck('n', 'parent_item_id')->map(fn ($n) => (float) $n)->all();
    }

    /** Money from a customer or to a supplier, or back again. A due can also be let go. */
    public static function settle(Party $party, float $amount, bool $back, string $account, string $date, float $waive = 0, ?string $note = null): void
    {
        DB::transaction(function () use ($party, $amount, $back, $account, $date, $waive, $note) {
            $party = Party::lockForUpdate()->findOrFail($party->id);
            $shop = Vendor::findOrFail($party->vendor_id);

            if ($amount > 0) {
                $in = ($party->type === 'customer') !== $back;
                $shop->cash()->create(['account' => $account, 'kind' => $party->type, 'amount' => $in ? $amount : -$amount, 'party_id' => $party->id, 'date' => $date, 'note' => $note]);
            }
            if ($waive > 0) {
                if ($waive > round((float) Party::withBalance()->find($party->id)->balance, 2)) {
                    static::fail('waive', __('This is more than the due.'));
                }
                static::create($shop, 'waiver', ['party_id' => $party->id, 'date' => $date, 'subtotal' => $waive, 'total' => $waive, 'note' => $note]);
            }
        }, 3);
    }

    /** Cash on delivery that the shop collected itself, or gave back after a return. */
    public static function online(Order $order, int $sign): void
    {
        if ($order->cash_collector === 'seller') {
            CashEntry::create(['vendor_id' => $order->vendor_id, 'account' => 'cash', 'kind' => $sign > 0 ? 'online' : 'online_return', 'amount' => $sign * (float) $order->total, 'order_id' => $order->id, 'date' => today()->toDateString()]);
        }
    }

    /** The platform paid out the wallet. */
    public static function withdrawal(Withdrawal $w): void
    {
        CashEntry::create(['vendor_id' => $w->vendor_id, 'account' => $w->method, 'kind' => 'withdrawal', 'amount' => $w->amount, 'note' => $w->note, 'date' => today()->toDateString()]);
    }

    /** Money in each place, with the empty ones too. */
    public static function accounts(Vendor $shop): array
    {
        $sums = $shop->cash()->groupBy('account')->selectRaw('account, sum(amount) as n')->toBase()->pluck('n', 'account');

        return collect(CashEntry::ACCOUNTS)->mapWithKeys(fn ($a) => [$a => round((float) ($sums[$a] ?? 0), 2)])->all();
    }

    /** What the shop has and owes right now. */
    public static function standing(Vendor $shop): array
    {
        $dues = DB::query()->fromSub(Party::withBalance()->where('vendor_id', $shop->id), 'p')
            ->groupBy('type')->selectRaw('type, sum(case when balance > 0 then balance else 0 end) as due, sum(case when balance < 0 then -balance else 0 end) as advance')->get()->keyBy('type');
        $sum = fn ($type, $key) => round((float) ($dues[$type]->$key ?? 0), 2);

        $have = [
            'money' => round(array_sum(static::accounts($shop)), 2),
            // Money that was asked for but not sent yet has already left the wallet
            'wallet' => round($shop->balance() + (float) $shop->withdrawals()->where('status', 'pending')->sum('amount'), 2),
            // An advance to a supplier is still the shop's money, an advance from a customer is not
            'receivable' => round($sum('customer', 'due') + $sum('supplier', 'advance'), 2),
            'stock' => round((float) $shop->products()->where('manage_stock', true)->where('stock_quantity', '>', 0)->sum(DB::raw('stock_quantity * coalesce(cost_price, 0)')), 2),
            'payable' => round($sum('supplier', 'due') + $sum('customer', 'advance'), 2),
        ];

        return [...$have, 'worth' => round($have['money'] + $have['wallet'] + $have['receivable'] + $have['stock'] - $have['payable'], 2),
            'uncosted' => $shop->products()->where('manage_stock', true)->where('stock_quantity', '>', 0)->whereNull('cost_price')->count()];
    }

    /** Profit and loss between two days, both included. */
    public static function profit(Vendor $shop, Carbon $from, Carbon $to): array
    {
        $days = [$from->toDateString(), $to->toDateString()];
        $sign = "(case when bills.type in ('sale', 'purchase') then 1 else -1 end)";
        $bills = fn (array $types) => DB::table('bills')->where('bills.vendor_id', $shop->id)->whereNull('cancelled_at')->whereIn('bills.type', $types)->where('bills.date', '>=', $days[0])->where('bills.date', '<=', $days[1]);
        $items = fn (array $types) => $bills($types)->join('bill_items', 'bill_items.bill_id', '=', 'bills.id');
        $orders = DB::table('orders')->where('orders.vendor_id', $shop->id)->where('orders.status', 'completed')->whereBetween('completed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
        $sold = (clone $orders)->join('order_items', 'order_items.order_id', '=', 'orders.id')->leftJoin('products', 'products.id', '=', 'order_items.product_id');
        $cost = 'coalesce(order_items.cost, products.cost_price)';

        $types = $bills(['sale', 'sale_return', 'waiver'])->groupBy('type')->selectRaw('type, sum(total) as total, count(*) as n')->get()->keyBy('type');
        $counter = $items(['sale', 'sale_return'])->selectRaw("sum($sign * quantity * coalesce(cost, 0)) as cost, sum(case when cost is null and bills.type = 'sale' then 1 else 0 end) as missing")->first();
        $online = (clone $orders)->selectRaw('sum(vendor_earning) as total, sum(commission_amount) as commission, count(*) as n')->first();
        $web = (clone $sold)->selectRaw("sum(quantity * coalesce($cost, 0)) as cost, sum(case when $cost is null then 1 else 0 end) as missing")->first();
        // Bought without adding it to the stock, such as shopping bags: it is used up, so it counts as spent
        $used = (float) $items(['purchase', 'purchase_return'])->whereNull('bill_items.product_id')->selectRaw("sum($sign * bill_items.total * bills.total / nullif(bills.subtotal, 0)) as n")->value('n');
        $entries = $shop->cash()->where('date', '>=', $days[0])->where('date', '<=', $days[1])->whereIn('kind', ['expense', 'income'])
            ->groupBy('kind', 'category')->selectRaw('kind, category, sum(amount) as n')->toBase()->get();

        $expenses = $entries->where('kind', 'expense')->map(fn ($e) => ['name' => $e->category ?? 'Other', 'amount' => round(-$e->n, 2)])->sortByDesc('amount')->values()->all();
        $of = fn ($type) => round((float) ($types[$type]->total ?? 0), 2);
        $r = [
            'sales' => $of('sale'), 'sales_count' => (int) ($types['sale']->n ?? 0), 'returns' => $of('sale_return'), 'waived' => $of('waiver'),
            'online' => round((float) $online->total, 2), 'online_count' => (int) $online->n, 'commission' => round((float) $online->commission, 2),
            'cost' => round((float) $counter->cost + (float) $web->cost, 2),
            'missing' => (int) $counter->missing + (int) $web->missing,
            'used' => round($used, 2),
            'income' => round((float) $entries->where('kind', 'income')->sum('n'), 2),
            'expenses' => $expenses,
        ];
        $r['revenue'] = round($r['sales'] - $r['returns'] - $r['waived'] + $r['online'], 2);
        $r['gross'] = round($r['revenue'] - $r['cost'], 2);
        $r['spent'] = round(array_sum(array_column($expenses, 'amount')) + $r['used'], 2);
        $r['net'] = round($r['gross'] + $r['income'] - $r['spent'], 2);

        // The best sellers of both the counter and the site
        $best = $items(['sale', 'sale_return'])->whereNotNull('product_id')->groupBy('product_id')
            ->selectRaw("product_id, max(name) as name, sum($sign * quantity) as n, sum($sign * bill_items.total * (bills.subtotal - bills.discount) / nullif(bills.subtotal, 0)) as amount, sum($sign * quantity * coalesce(cost, 0)) as cost")->get()
            ->concat((clone $sold)->groupBy('order_items.product_id')->selectRaw("order_items.product_id, max(product_name) as name, sum(quantity) as n, sum(vendor_amount) as amount, sum(quantity * coalesce($cost, 0)) as cost")->get());
        $r['best'] = $best->groupBy('product_id')->map(fn ($g) => ['name' => $g[0]->name, 'n' => (float) $g->sum('n'), 'amount' => round($g->sum('amount'), 2), 'profit' => round($g->sum('amount') - $g->sum('cost'), 2)])
            ->filter(fn ($b) => $b['n'] > 0)->sortByDesc('amount')->take(10)->values()->all();

        return $r;
    }

    /** Everything between the shop and one customer or supplier, oldest first, with the due after each line. */
    public static function ledger(Party $party): Collection
    {
        $way = $party->type === 'customer' ? -1 : 1;
        $due = $party->opening;

        return $party->bills()->whereNull('cancelled_at')->get()->map(fn ($b) => [
            'date' => $b->date, 'at' => $b->created_at->timestamp, 'kind' => $b->type, 'ref' => $b->ref, 'bill' => $b->id, 'note' => $b->note,
            'change' => in_array($b->type, ['sale', 'purchase'], true) ? $b->total : -$b->total,
        ])->concat($party->entries()->with('bill')->get()->map(fn ($e) => [
            'date' => $e->date, 'at' => $e->created_at->timestamp, 'kind' => $e->amount > 0 ? 'money_in' : 'money_out', 'account' => $e->account, 'ref' => $e->bill?->ref, 'bill' => $e->bill_id, 'note' => $e->note,
            'entry' => $e->manual ? $e->id : null, 'change' => $way * $e->amount,
        ]))->sortBy([['date', 'asc'], ['at', 'asc']])->values()->map(function ($row) use (&$due) {
            $due = round($due + $row['change'], 2);

            return [...$row, 'due' => $due];
        });
    }

    /* ---------- Inside ---------- */

    /** Check the lines of a new bill against the shop's own products, and lock those products. */
    private static function lines(Vendor $shop, string $type, array $items): Collection
    {
        $ids = collect($items)->pluck('product_id')->filter()->unique()->sort()->values();
        $products = $shop->products()->with(['variants' => fn ($q) => $q->lockForUpdate()])->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $wanted = [];

        return collect($items)->values()->map(function ($i, $at) use ($products, $type, &$wanted) {
            $quantity = round((float) $i['quantity'], 3);
            $price = round((float) $i['price'], 2);
            $line = ['product' => null, 'product_id' => null, 'variant_id' => null, 'variant_name' => null, 'unit' => null, 'name' => $i['name'] ?? '', 'quantity' => $quantity, 'price' => $price,
                'cost' => $type === 'sale' && isset($i['cost']) ? round((float) $i['cost'], 2) : null, 'total' => round($quantity * $price, 2)];

            if (empty($i['product_id'])) {
                return blank($line['name']) ? static::fail("items.$at.name", __('Write what it is.')) : $line;
            }

            $product = $products->get($i['product_id']) ?? static::fail("items.$at.quantity", __('This product is no longer in your shop.'));
            $variant = empty($i['variant_id']) ? null : $product->variants->firstWhere('id', $i['variant_id']);

            if ($product->variants->isNotEmpty() && ! $variant) {
                static::fail("items.$at.quantity", __('Choose an option first.'));
            }
            if ($quantity != (int) $quantity) {
                static::fail("items.$at.quantity", __('Products from your stock are counted in whole numbers.'));
            }

            // The same product can be on two lines
            $key = $product->id.'-'.($variant?->id ?? 0);
            $wanted[$key] = ($wanted[$key] ?? 0) + $quantity;
            if ($type === 'sale') {
                static::enough($product, $variant, $wanted[$key], "items.$at.quantity");
            }

            return [...$line, 'product' => $product, 'product_id' => $product->id, 'variant_id' => $variant?->id, 'name' => $product->name, 'variant_name' => $variant?->name, 'unit' => $product->unit,
                'cost' => $type === 'sale' && $product->cost_price !== null ? (float) $product->cost_price : null];
        });
    }

    private static function enough(Product $product, $variant, float $quantity, string $field): void
    {
        $have = $variant ? $variant->stock_quantity : $product->stock_quantity;

        if ($product->manage_stock && ! $product->backorders && $quantity > $have) {
            static::fail($field, __('Only :n of :product in stock.', ['n' => Text::num(max(0, $have)), 'product' => $product->name]));
        }
    }

    /** Move the stock of saved lines, after checking that nothing goes out that is not there. */
    private static function stock(array $lines, int $way): void
    {
        $lines = collect($lines)->whereNotNull('product_id')->sortBy('product_id');
        $products = Product::withTrashed()->with(['variants' => fn ($q) => $q->lockForUpdate()])->whereIn('id', $lines->pluck('product_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        if ($way < 0) {
            foreach ($lines->groupBy(fn ($l) => $l['product_id'].'-'.$l['variant_id']) as $same) {
                if ($product = $products->get($same[0]['product_id'])) {
                    static::enough($product, $product->variants->firstWhere('id', $same[0]['variant_id']), $same->sum('quantity'), 'items');
                }
            }
        }
        foreach ($way ? $lines : [] as $line) {
            Product::moveStock($line['product_id'], $line['variant_id'], $way * (int) $line['quantity']);
        }
    }

    /** The product's cost becomes the average of what is on the shelf and what just came in. */
    private static function learnCost(Product $product, float $quantity, float $price): void
    {
        $fresh = Product::whereKey($product->id)->first(['id', 'stock_quantity', 'cost_price', 'manage_stock']);
        $have = $fresh->manage_stock && $fresh->cost_price !== null ? max(0, $fresh->stock_quantity) : 0;

        // Straight to the table: a new cost is no news for customers
        DB::table('products')->where('id', $product->id)->update(['cost_price' => round(($have * (float) $fresh->cost_price + $quantity * $price) / ($have + $quantity), 2)]);
    }

    private static function party(Vendor $shop, string $type, array $data): ?Party
    {
        if (! empty($data['party_id'])) {
            return $shop->parties()->where('type', $type)->find($data['party_id']) ?? static::fail('party_id', __('Choose one from the list.'));
        }
        if (blank($data['new_party']['name'] ?? null)) {
            return null;
        }

        $phone = $data['new_party']['phone'] ?? null;
        $known = $phone ? $shop->parties()->where('type', $type)->where('phone', $phone)->first() : null;

        return $known ?? $shop->parties()->create(['type' => $type, 'name' => $data['new_party']['name'], 'phone' => $phone]);
    }

    private static function create(Vendor $shop, string $type, array $data): Bill
    {
        // One bill at a time, so every shop counts 1, 2, 3 without gaps or doubles
        Vendor::whereKey($shop->id)->lockForUpdate()->first(['id']);

        return $shop->bills()->create([...$data, 'type' => $type, 'no' => (int) $shop->bills()->where('type', $type)->max('no') + 1]);
    }

    private static function money(Bill $bill, string $account, float $amount): void
    {
        if ($amount != 0) {
            $bill->entries()->create(['vendor_id' => $bill->vendor_id, 'party_id' => $bill->party_id, 'account' => $account, 'kind' => $bill->type, 'amount' => $amount, 'date' => $bill->date]);
        }
    }

    private static function taka(float $amount): string
    {
        return '৳'.Text::num(number_format($amount, 2));
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
