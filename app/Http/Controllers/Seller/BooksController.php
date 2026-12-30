<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\CashEntry;
use App\Models\Party;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Books;
use App\Services\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** The shop's own books: counter sales, purchases, customers, suppliers, cash and profit. Every query starts from the shop. */
class BooksController extends Controller
{
    private const BILLS = ['sales' => ['sale', 'sale_return', 'waiver'], 'purchases' => ['purchase', 'purchase_return']];

    private const PEOPLE = ['customers' => 'customer', 'suppliers' => 'supplier'];

    private function shop(): Vendor
    {
        return request()->user()->vendor;
    }

    private function findBill(string $kind, int $id): Bill
    {
        return $this->shop()->bills()->whereIn('type', self::BILLS[$kind])->findOrFail($id);
    }

    private function findParty(string $people, int $id): Party
    {
        return $this->shop()->parties()->withBalance()->where('type', self::PEOPLE[$people])->findOrFail($id);
    }

    /** Rules shared by every form that moves money. */
    private function moneyRules(): array
    {
        return ['account' => ['required', Rule::in(CashEntry::ACCOUNTS)], 'date' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'nullable|string|max:300'];
    }

    /** [from, to] of a list or report. Without dates it is this month, or everything when $open. */
    private function days(Request $request, bool $open = false): array
    {
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);

        return [
            $request->query('from') ? Carbon::parse($request->query('from')) : ($open ? null : now()->startOfMonth()),
            $request->query('to') ? Carbon::parse($request->query('to')) : ($open ? null : today()),
        ];
    }

    private static function between($query, array $days)
    {
        return $query->when($days[0], fn ($q, $d) => $q->where('date', '>=', $d->toDateString()))->when($days[1], fn ($q, $d) => $q->where('date', '<=', $d->toDateString()));
    }

    /* ---------- Looking things up while writing a bill ---------- */

    public function items(Request $request)
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $products = $this->shop()->products()->with('variants')
            ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('barcode', $q)->orWhere('sku', 'like', "$q%")->orWhere('product_code', $q)))
            ->orderByRaw('case when barcode = ? or sku = ? then 0 else 1 end', [$q, $q])->orderBy('name')->limit(30)->get();

        return response()->json($products->flatMap(fn ($p) => ($p->variants->isEmpty() ? collect([null]) : $p->variants)
            ->map(fn ($v) => [
                'product_id' => $p->id, 'variant_id' => $v?->id, 'name' => $p->name, 'variant_name' => $v?->name, 'unit' => $p->unit, 'thumbnail' => $p->thumbnail,
                'price' => (float) ($v?->price ?: $p->effective_price), 'cost' => $p->cost_price === null ? null : (float) $p->cost_price,
                'stock' => $p->manage_stock ? ($v ? $v->stock_quantity : $p->stock_quantity) : null, 'backorders' => $p->backorders,
                'exact' => $q !== '' && in_array($q, [$p->barcode, $p->sku, $p->product_code], true),
            ]))->values());
    }

    public function people(Request $request)
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return response()->json($this->shop()->parties()->withBalance()->where('type', $request->query('type') === 'supplier' ? 'supplier' : 'customer')
            ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->orderByDesc('updated_at')->limit(20)->get()->map->only(['id', 'name', 'phone', 'balance']));
    }

    /* ---------- Sales and purchases ---------- */

    public function bills(Request $request, string $kind)
    {
        $days = $this->days($request, open: true);
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $main = self::BILLS[$kind][0];
        $list = self::between($this->shop()->bills()->whereIn('type', self::BILLS[$kind]), $days)
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->whereHas('party', fn ($p) => $p->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%"))
                ->orWhereHas('items', fn ($i) => $i->where('name', 'like', "%$q%"))
                ->when(preg_match('/^(?:[a-z]+-)?(\d+)$/i', $q, $m), fn ($w) => $w->orWhere('no', $m[1]))));
        $sum = (clone $list)->whereNull('cancelled_at')->groupBy('type')->selectRaw('type, sum(total) as n')->toBase()->pluck('n', 'type');
        $list->with('party:id,name,phone')->withSum('entries as paid', 'amount')->latest('date')->latest('id');

        if ($request->boolean('csv')) {
            return Csv::download($kind.'-'.today()->toDateString(), array_map('__', ['Date', 'Bill', $kind === 'sales' ? 'Customer' : 'Supplier', 'Phone number', 'Total', 'Money in or out', 'Status']),
                $list->lazy()->map(fn ($b) => [$b->date, $b->ref, $b->party?->name, $b->party?->phone, $b->total, (float) $b->paid, $b->cancelled_at ? __('Cancelled') : '']));
        }

        return Inertia::render('Seller/Bills', [
            'kind' => $kind, 'bills' => $list->paginate(25)->withQueryString(),
            'total' => round((float) ($sum[$main] ?? 0) - (float) ($sum[$main.'_return'] ?? 0) - (float) ($sum['waiver'] ?? 0), 2),
            'filters' => (object) $request->only(['q', 'from', 'to']),
        ]);
    }

    public function newBill(Request $request, string $kind)
    {
        $party = $request->integer('party') ? $this->shop()->parties()->withBalance()->where('type', $kind === 'sales' ? 'customer' : 'supplier')->find($request->integer('party')) : null;

        return Inertia::render('Seller/BillForm', ['kind' => $kind, 'accounts' => CashEntry::ACCOUNTS, 'today' => today()->toDateString(), 'party' => $party?->only(['id', 'name', 'phone', 'balance'])]);
    }

    public function saveBill(Request $request, string $kind)
    {
        $phone = $request->input('new_party.phone');
        if (is_string($phone) && $phone !== '') {
            $request->merge(['new_party' => [...(array) $request->new_party, 'phone' => User::normalizePhone($phone) ?? $phone]]);
        }

        $money = 'nullable|numeric|min:0|max:99999999';
        $data = $request->validate([
            ...$this->moneyRules(),
            'items' => 'required|array|min:1|max:200', 'items.*' => 'array',
            'items.*.product_id' => 'nullable|integer', 'items.*.variant_id' => 'nullable|integer', 'items.*.name' => 'nullable|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.001|max:999999', 'items.*.price' => 'required|numeric|min:0|max:99999999', 'items.*.cost' => $money,
            'discount' => $money, 'extra' => $money, 'paid' => $money,
            'party_id' => 'nullable|integer', 'new_party' => 'nullable|array', 'new_party.name' => 'nullable|string|max:100', 'new_party.phone' => 'nullable|string|max:20',
        ], ['items.required' => __('Add at least one item.')], ['items.*.quantity' => __('Quantity'), 'items.*.price' => __('Price'), 'items.*.cost' => __('Your cost'), 'discount' => __('Discount'), 'paid' => __('Amount')]);

        $bill = Books::bill($this->shop(), self::BILLS[$kind][0], $data);

        return redirect("/seller/$kind/{$bill->id}")->with('status', $kind === 'sales' ? __('Sale saved.') : __('Purchase saved.'));
    }

    public function bill(string $kind, int $id)
    {
        $bill = $this->findBill($kind, $id)->load(['items', 'entries', 'party', 'parent', 'returns']);

        return Inertia::render('Seller/Bill', [
            'kind' => $kind, 'bill' => $bill, 'returned' => (object) Books::returned($bill),
            'balance' => $bill->party_id ? Party::withBalance()->find($bill->party_id)->balance : null,
            'accounts' => CashEntry::ACCOUNTS, 'today' => today()->toDateString(),
        ]);
    }

    /** A receipt or voucher to print. It never shows what the goods cost the shop. */
    public function printBill(string $kind, int $id)
    {
        $bill = $this->findBill($kind, $id)->load(['items', 'party', 'parent'])->loadSum('entries as paid', 'amount');
        $bill->items->makeHidden('cost');
        $shop = $this->shop();

        return Inertia::render('Seller/Receipt', [
            'kind' => $kind, 'bill' => $bill, 'balance' => $bill->party_id ? Party::withBalance()->find($bill->party_id)->balance : null,
            'shop' => [...$shop->only(['shop_name', 'phone', 'email', 'logo', 'full_address', 'bin_number'])],
        ]);
    }

    public function returnBill(Request $request, string $kind, int $id)
    {
        $bill = $this->findBill($kind, $id);
        $data = $request->validate([...$this->moneyRules(), 'items' => 'required|array', 'items.*' => 'nullable|numeric|min:0|max:999999', 'refund' => 'nullable|numeric|min:0|max:99999999'], [], ['refund' => __('Amount'), 'items.*' => __('Quantity')]);
        $return = Books::giveBack($bill, $data['items'], (float) ($data['refund'] ?? 0), $data['account'], $data['date'], $data['note'] ?? null);

        return redirect("/seller/$kind/{$return->id}")->with('status', __('Return saved.'));
    }

    public function cancelBill(string $kind, int $id)
    {
        Books::cancel($this->findBill($kind, $id));

        return back()->with('status', __('Bill cancelled.'));
    }

    /* ---------- Customers and suppliers ---------- */

    public function parties(Request $request, string $people)
    {
        $type = self::PEOPLE[$people];
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $list = $this->shop()->parties()->withBalance()->where('type', $type)
            ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->when($request->status === 'due', fn ($p) => $p->whereRaw(Party::BALANCE.' > 0.004'))
            ->when($request->status === 'due', fn ($p) => $p->orderByDesc('balance'), fn ($p) => $p->orderBy('name'))->orderBy('parties.id');

        if ($request->boolean('csv')) {
            return Csv::download($people.'-'.today()->toDateString(), array_map('__', ['Name', 'Phone number', 'Email', 'Address', 'Due']),
                $list->get()->map(fn ($p) => [$p->name, $p->phone, $p->email, $p->address, $p->balance]));
        }

        $sum = DB::query()->fromSub(Party::withBalance()->where('vendor_id', $this->shop()->id)->where('type', $type), 'p')->selectRaw('count(*) as n, sum(case when balance > 0 then balance else 0 end) as due')->first();

        return Inertia::render('Seller/Parties', [
            'people' => $people, 'parties' => $list->paginate(25)->withQueryString(), 'count' => (int) $sum->n, 'due' => round((float) $sum->due, 2),
            'filters' => (object) $request->only(['q', 'status']),
        ]);
    }

    public function party(string $people, int $id)
    {
        $party = $this->findParty($people, $id);
        $ledger = Books::ledger($party);

        return Inertia::render('Seller/Party', [
            'people' => $people, 'party' => $party, 'ledger' => $ledger->reverse()->take(500)->values(), 'more' => max(0, $ledger->count() - 500),
            'accounts' => CashEntry::ACCOUNTS, 'today' => today()->toDateString(), 'shop' => $this->shop()->only(['shop_name', 'phone', 'full_address']),
        ]);
    }

    public function saveParty(Request $request, string $people, ?int $id = null)
    {
        $party = $id ? $this->shop()->parties()->where('type', self::PEOPLE[$people])->findOrFail($id) : null;
        $request->merge(['phone' => $request->phone ? (User::normalizePhone($request->phone) ?? $request->phone) : null]);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('parties')->ignore($party)->where('vendor_id', $this->shop()->id)->where('type', self::PEOPLE[$people])],
            'email' => 'nullable|email|max:255', 'address' => 'nullable|string|max:300', 'note' => 'nullable|string|max:500',
            'opening' => 'nullable|numeric|min:-99999999|max:99999999',
        ], ['phone.unique' => __('This number is already in your list.')], ['opening' => __('Due from before')]);
        $data['opening'] ??= 0;

        $party ? $party->update($data) : $party = $this->shop()->parties()->create([...$data, 'type' => self::PEOPLE[$people]]);

        return $id ? back()->with('status', __('Saved.')) : redirect("/seller/$people/{$party->id}")->with('status', __('Saved.'));
    }

    public function deleteParty(string $people, int $id)
    {
        $party = $this->findParty($people, $id);

        if ($party->bills()->exists() || $party->entries()->exists()) {
            throw ValidationException::withMessages(['party' => __('There are bills or payments under this name, so it cannot be deleted.')]);
        }
        $party->delete();

        return redirect("/seller/$people")->with('status', __('Deleted.'));
    }

    public function pay(Request $request, string $people, int $id)
    {
        $party = $this->findParty($people, $id);
        $data = $request->validate([...$this->moneyRules(), 'amount' => 'nullable|required_without:waive|numeric|min:0.01|max:99999999', 'back' => 'boolean', 'waive' => [$people === 'customers' ? 'nullable' : 'prohibited', 'numeric', 'min:0.01', 'max:99999999']],
            ['amount.required_without' => __('Enter an amount.')], ['waive' => __('Amount')]);
        Books::settle($party, round((float) ($data['amount'] ?? 0), 2), $data['back'] ?? false, $data['account'], $data['date'], round((float) ($data['waive'] ?? 0), 2), $data['note'] ?? null);

        return back()->with('status', __('Payment saved.'));
    }

    /* ---------- Cash and expenses ---------- */

    public function cash(Request $request)
    {
        $request->validate(['account' => ['nullable', Rule::in(CashEntry::ACCOUNTS)], 'kind' => 'nullable|in:expense']);
        $days = $this->days($request, open: true);
        $list = self::between($this->shop()->cash(), $days)->when($request->query('account'), fn ($q, $a) => $q->where('account', $a))->when($request->query('kind'), fn ($q, $k) => $q->where('kind', $k));
        // Moving money between two places of the shop is neither income nor spending
        $sum = (clone $list)->where('kind', '!=', 'transfer')->selectRaw('sum(case when amount > 0 then amount else 0 end) as come, sum(case when amount < 0 then -amount else 0 end) as gone')->toBase()->first();
        $list->with(['party:id,name,type', 'bill:id,type,no', 'order:id,order_number'])->latest('date')->latest('id');

        if ($request->boolean('csv')) {
            $names = ['cash' => 'Cash', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank account'];

            return Csv::download('cash-'.today()->toDateString(), array_map('__', ['Date', 'Account', 'What', 'Name', 'Bill', 'Note', 'Amount']),
                $list->lazy()->map(fn ($e) => [$e->date, __($names[$e->account]), __(self::kindName($e)), $e->party?->name, $e->bill?->ref ?? $e->order?->order_number, $e->note, $e->amount]));
        }

        return Inertia::render('Seller/Cash', [
            'balances' => Books::accounts($this->shop()), 'entries' => $list->paginate(30)->withQueryString()->through(fn ($e) => [...$e->only(['id', 'date', 'account', 'amount', 'note', 'bill_id', 'order_id', 'kind', 'manual']), 'what' => self::kindName($e), 'party' => $e->party, 'ref' => $e->bill?->ref ?? $e->order?->order_number]),
            'in' => round((float) $sum->come, 2), 'out' => round((float) $sum->gone, 2),
            'accounts' => CashEntry::ACCOUNTS, 'categories' => CashEntry::CATEGORIES, 'today' => today()->toDateString(),
            'filters' => (object) $request->only(['account', 'kind', 'from', 'to']),
        ]);
    }

    /** What an entry is called, in English; the page translates it. */
    private static function kindName(CashEntry $e): string
    {
        return match ($e->kind) {
            'expense' => $e->category ?? 'Other', 'income' => 'Other income', 'sale' => 'Counter sale', 'sale_return' => 'Sale returned', 'purchase' => 'Purchase', 'purchase_return' => 'Purchase returned',
            'customer' => $e->amount > 0 ? 'Due collected' : 'Paid back to customer', 'supplier' => $e->amount < 0 ? 'Paid to supplier' : 'Back from supplier',
            'owner_in' => 'Owner put in', 'owner_out' => 'Owner took out', 'opening' => 'Money at the start', 'transfer' => 'Moved between accounts',
            'withdrawal' => 'From the site wallet', 'online' => 'Online order, cash', 'online_return' => 'Online order returned', 'platform' => 'Paid to the platform', default => $e->kind,
        };
    }

    public function saveCash(Request $request)
    {
        $data = $request->validate([
            ...$this->moneyRules(), 'kind' => ['required', Rule::in([...array_keys(CashEntry::MANUAL), 'transfer'])], 'amount' => 'required|numeric|min:0.01|max:99999999',
            'category' => ['nullable', 'required_if:kind,expense', Rule::in(CashEntry::CATEGORIES)], 'to' => ['nullable', 'required_if:kind,transfer', 'different:account', Rule::in(CashEntry::ACCOUNTS)],
        ], ['to.different' => __('Choose two different accounts.'), 'to.required_if' => __('Choose where it goes.'), 'category.required_if' => __('Choose what it was for.')]);
        $amount = round((float) $data['amount'], 2);
        $entry = ['date' => $data['date'], 'note' => $data['note'] ?? null, 'kind' => $data['kind']];

        DB::transaction(function () use ($data, $amount, $entry) {
            if ($data['kind'] === 'transfer') {
                $entry['pair'] = (string) Str::uuid();
                $this->shop()->cash()->create([...$entry, 'account' => $data['account'], 'amount' => -$amount]);
                $this->shop()->cash()->create([...$entry, 'account' => $data['to'], 'amount' => $amount]);
            } else {
                $this->shop()->cash()->create([...$entry, 'account' => $data['account'], 'amount' => CashEntry::MANUAL[$data['kind']] * $amount, 'category' => $data['kind'] === 'expense' ? $data['category'] : null]);
            }
        });

        return back()->with('status', __('Saved.'));
    }

    public function deleteCash(int $id)
    {
        $entry = $this->shop()->cash()->findOrFail($id);
        if (! $entry->manual) {
            throw ValidationException::withMessages(['entry' => __('This line belongs to a bill or an order. Change it there.')]);
        }
        $entry->pair ? $this->shop()->cash()->where('pair', $entry->pair)->delete() : $entry->delete();

        return back()->with('status', __('Deleted.'));
    }

    /* ---------- Profit ---------- */

    public function accounts(Request $request)
    {
        $days = $this->days($request);
        $shop = $this->shop();
        $profit = Books::profit($shop, ...$days);

        if ($request->boolean('csv')) {
            $rows = [['Counter sales', $profit['sales']], ['Returned at the counter', -$profit['returns']], ['Dues let go', -$profit['waived']], ['Online sales, after commission', $profit['online']], ['What the goods cost', -$profit['cost']], ['Profit on goods', $profit['gross']], ['Other income', $profit['income']],
                ...array_map(fn ($e) => [$e['name'], -$e['amount']], $profit['expenses']), ['Bought for use in the shop', -$profit['used']], ['Net profit', $profit['net']]];

            return Csv::download("profit-{$days[0]->toDateString()}-to-{$days[1]->toDateString()}", array_map('__', ['What', 'Amount']), array_map(fn ($r) => [__($r[0]), $r[1]], $rows));
        }

        return Inertia::render('Seller/Accounts', ['profit' => $profit, 'standing' => Books::standing($shop), 'from' => $days[0]->toDateString(), 'to' => $days[1]->toDateString(), 'today' => today()->toDateString()]);
    }
}
