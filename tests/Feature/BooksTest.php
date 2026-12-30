<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\CashEntry;
use App\Models\Party;
use App\Models\Vendor;
use App\Services\Books;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class BooksTest extends TestCase
{
    private Vendor $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shop = $this->shop();
        $this->actingAs($this->shop->user);
    }

    private function bill(string $kind, array $items, array $with = [])
    {
        return $this->post("/seller/$kind", ['items' => $items, 'account' => 'cash', 'date' => today()->toDateString(), ...$with]);
    }

    private function money(array $with = []): array
    {
        return ['account' => 'cash', 'date' => today()->toDateString(), ...$with];
    }

    private function due(int $id): float
    {
        return Party::withBalance()->find($id)->balance;
    }

    private function profit(): array
    {
        return Books::profit($this->shop, now()->startOfMonth(), today());
    }

    public function test_a_counter_sale_moves_stock_money_and_due(): void
    {
        $p = $this->product($this->shop, ['cost_price' => 700]);
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 2, 'price' => 1000], ['name' => 'Repair', 'quantity' => 1.5, 'price' => 100]],
            ['discount' => 50, 'extra' => 30, 'paid' => 1000, 'account' => 'bkash', 'new_party' => ['name' => 'Karim', 'phone' => '+880 1712-345678']])->assertSessionHasNoErrors();

        $sale = Bill::first();
        $this->assertSame(['S-1', 2130.0], [$sale->ref, $sale->total]);
        $this->assertSame(8, $p->fresh()->stock_quantity);
        $this->assertSame(1130.0, $this->due($sale->party_id));
        $this->assertSame(1000.0, Books::accounts($this->shop)['bkash']);
        $this->assertSame('01712345678', Party::first()->phone);

        // The same phone is the same customer
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 1, 'price' => 1000]], ['new_party' => ['name' => 'Abdul Karim', 'phone' => '01712345678']])->assertSessionHasNoErrors();
        $this->assertSame(1, Party::count());
        $this->assertSame(2130.0, $this->due($sale->party_id));

        $r = $this->profit();
        $this->assertSame([3130.0, 2100.0, 1030.0, 1], [$r['revenue'], $r['cost'], $r['net'], $r['missing']]);
    }

    public function test_a_sale_is_refused_when_it_does_not_add_up(): void
    {
        $p = $this->product($this->shop, ['stock_quantity' => 3]);
        $line = ['product_id' => $p->id, 'quantity' => 1, 'price' => 1000];
        $this->bill('sales', [])->assertSessionHasErrors('items');
        $this->bill('sales', [$line], ['paid' => 500])->assertSessionHasErrors('party_id');
        $this->bill('sales', [$line], ['paid' => 1500])->assertSessionHasErrors('paid');
        $this->bill('sales', [$line], ['discount' => 1001])->assertSessionHasErrors('discount');
        $this->bill('sales', [[...$line, 'quantity' => 2], [...$line, 'quantity' => 2]], ['paid' => 4000])->assertSessionHasErrors('items.1.quantity');
        $this->bill('sales', [[...$line, 'quantity' => 1.5]], ['paid' => 1500])->assertSessionHasErrors('items.0.quantity');
        $this->bill('sales', [['quantity' => 1, 'price' => 5]], ['paid' => 5])->assertSessionHasErrors('items.0.name');
        $this->bill('sales', [$line], ['paid' => 1000, 'date' => today()->addDay()->toDateString()])->assertSessionHasErrors('date');
        $this->assertSame([0, 0, 3], [Bill::count(), CashEntry::count(), $p->fresh()->stock_quantity]);
    }

    public function test_options_are_sold_from_their_own_stock(): void
    {
        $p = $this->product($this->shop, ['stock_quantity' => 5]);
        $small = $p->variants()->create(['name' => 'S', 'stock_quantity' => 2]);
        $p->variants()->create(['name' => 'L', 'stock_quantity' => 3]);
        $line = ['product_id' => $p->id, 'quantity' => 2, 'price' => 100];
        $this->bill('sales', [$line], ['paid' => 200])->assertSessionHasErrors('items.0.quantity');
        $this->bill('sales', [[...$line, 'variant_id' => $small->id]], ['paid' => 200])->assertSessionHasNoErrors();
        $this->assertSame([0, 3], [$small->fresh()->stock_quantity, $p->fresh()->stock_quantity]);
        $this->assertCount(2, $this->get('/seller/items?q=Product')->assertOk()->json());
        $this->get('/seller/people')->assertOk();
    }

    public function test_returns_give_back_exactly_what_was_paid(): void
    {
        $p = $this->product($this->shop, ['cost_price' => 60]);
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 3, 'price' => 100]], ['discount' => 100, 'extra' => 40, 'paid' => 240])->assertSessionHasNoErrors();
        $sale = Bill::first();
        $item = $sale->items->first()->id;
        $url = "/seller/sales/{$sale->id}/return";

        $this->post($url, $this->money(['items' => [$item => 4], 'refund' => 0]))->assertSessionHasErrors('items');
        $this->post($url, $this->money(['items' => [$item => 0]]))->assertSessionHasErrors('items');
        $this->post($url, $this->money(['items' => [$item => 1], 'refund' => 50]))->assertSessionHasErrors('refund');
        $this->post($url, $this->money(['items' => [$item => 1], 'refund' => 66.67]))->assertSessionHasNoErrors();
        $this->post("/seller/sales/{$sale->id}/cancel")->assertSessionHasErrors('bill');
        $this->post($url, $this->money(['items' => [$item => 2], 'refund' => 133.33]))->assertSessionHasNoErrors();
        $this->post($url, $this->money(['items' => [$item => 1], 'refund' => 0]))->assertSessionHasErrors('items');

        $this->assertSame(10, $p->fresh()->stock_quantity);
        $this->assertSame(40.0, Books::accounts($this->shop)['cash']);
        $r = $this->profit();
        $this->assertSame([0.0, 40.0], [$r['cost'], $r['net']]);
    }

    public function test_a_return_on_credit_lowers_the_due(): void
    {
        $p = $this->product($this->shop);
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 2, 'price' => 500]], ['new_party' => ['name' => 'Rina']]);
        $sale = Bill::first();
        $this->post("/seller/sales/{$sale->id}/return", $this->money(['items' => [$sale->items[0]->id => 1], 'refund' => 0]))->assertSessionHasNoErrors();
        $this->assertSame(500.0, $this->due($sale->party_id));
        $this->assertSame(0, CashEntry::count());
    }

    public function test_a_purchase_adds_stock_and_averages_the_cost(): void
    {
        $p = $this->product($this->shop, ['cost_price' => 100, 'stock_quantity' => 10]);
        $this->bill('purchases', [['product_id' => $p->id, 'quantity' => 10, 'price' => 200]], ['discount' => 200, 'paid' => 800, 'new_party' => ['name' => 'Wholesaler']])->assertSessionHasNoErrors();
        $buy = Bill::first();
        $this->assertSame([20, '140.00'], [$p->fresh()->stock_quantity, $p->fresh()->cost_price]);
        $this->assertSame([1000.0, -800.0], [$this->due($buy->party_id), Books::accounts($this->shop)['cash']]);

        $this->post("/seller/suppliers/{$buy->party_id}/pay", $this->money(['amount' => 400]))->assertSessionHasNoErrors();
        $this->assertSame(600.0, $this->due($buy->party_id));
        $this->post("/seller/purchases/{$buy->id}/return", $this->money(['items' => [$buy->items[0]->id => 5], 'refund' => 0]))->assertSessionHasNoErrors();
        $this->assertSame([-300.0, 15], [$this->due($buy->party_id), $p->fresh()->stock_quantity]);
        $this->assertSame(0.0, $this->profit()['net']);

        // Shopping bags are used up, not kept in stock
        $this->bill('purchases', [['name' => 'Bags', 'quantity' => 2.5, 'price' => 40]], ['paid' => 100])->assertSessionHasNoErrors();
        $this->assertSame([-100.0, 100.0], [$this->profit()['net'], $this->profit()['used']]);
    }

    public function test_a_cancelled_bill_leaves_nothing_behind(): void
    {
        $p = $this->product($this->shop, ['stock_quantity' => 0]);
        $this->bill('purchases', [['product_id' => $p->id, 'quantity' => 5, 'price' => 10]], ['paid' => 50]);
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 3, 'price' => 20]], ['paid' => 20, 'new_party' => ['name' => 'Rina']]);
        [$buy, $sale] = [Bill::where('type', 'purchase')->first(), Bill::where('type', 'sale')->first()];

        $this->post("/seller/purchases/{$buy->id}/cancel")->assertSessionHasErrors('items');
        $this->post("/seller/sales/{$sale->id}/cancel")->assertSessionHasNoErrors();
        $this->post("/seller/sales/{$sale->id}/cancel")->assertSessionHasErrors('bill');
        $this->post("/seller/purchases/{$buy->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame([0, 0, 0.0, 0.0], [$p->fresh()->stock_quantity, CashEntry::count(), $this->due($sale->party_id), $this->profit()['net']]);
        $this->bill('sales', [['name' => 'x', 'quantity' => 1, 'price' => 1]], ['paid' => 1]);
        $this->assertSame('S-2', Bill::latest('id')->first()->ref);
    }

    public function test_dues_are_collected_waived_and_listed(): void
    {
        $this->post('/seller/customers', ['name' => 'Karim', 'phone' => '01712 345678', 'opening' => 500])->assertSessionHasNoErrors();
        $id = Party::value('id');
        $this->post('/seller/customers', ['name' => 'Other', 'phone' => '01712345678'])->assertSessionHasErrors('phone');
        $pay = "/seller/customers/$id/pay";
        $this->post($pay, $this->money())->assertSessionHasErrors('amount');
        $this->post($pay, $this->money(['amount' => 300, 'waive' => 201]))->assertSessionHasErrors('waive');
        $this->assertSame(500.0, $this->due($id));
        $this->post($pay, $this->money(['amount' => 300, 'waive' => 50]))->assertSessionHasNoErrors();
        $this->assertSame([150.0, -50.0], [$this->due($id), $this->profit()['net']]);
        $this->post($pay, $this->money(['amount' => 200]));
        $this->post($pay, $this->money(['amount' => 50, 'back' => true]));
        $this->assertSame([0.0, 450.0], [$this->due($id), Books::accounts($this->shop)['cash']]);

        $this->get("/seller/customers/$id")->assertInertia(fn (Page $p) => $p->has('ledger', 4)->where('ledger.0.due', 0));
        $this->get('/seller/customers?status=due')->assertInertia(fn (Page $p) => $p->has('parties.data', 0)->where('count', 1));
        $this->delete("/seller/customers/$id")->assertSessionHasErrors('party');
        $this->post('/seller/suppliers', ['name' => 'Empty']);
        $this->delete('/seller/suppliers/'.Party::latest('id')->value('id'))->assertSessionHasNoErrors();
        $this->assertSame(1, Party::count());
    }

    public function test_cash_book_and_net_profit(): void
    {
        $this->post('/seller/cash', $this->money(['kind' => 'opening', 'amount' => 5000]))->assertSessionHasNoErrors();
        $this->post('/seller/cash', $this->money(['kind' => 'expense', 'amount' => 700]))->assertSessionHasErrors('category');
        $this->post('/seller/cash', $this->money(['kind' => 'expense', 'amount' => 700, 'category' => 'Rent']))->assertSessionHasNoErrors();
        $this->post('/seller/cash', $this->money(['kind' => 'income', 'amount' => 100]));
        $this->post('/seller/cash', $this->money(['kind' => 'transfer', 'amount' => 1000, 'to' => 'cash']))->assertSessionHasErrors('to');
        $this->post('/seller/cash', $this->money(['kind' => 'transfer', 'amount' => 1000, 'to' => 'bank']))->assertSessionHasNoErrors();
        $this->assertSame([3400.0, 1000.0], [Books::accounts($this->shop)['cash'], Books::accounts($this->shop)['bank']]);
        $this->assertSame(-600.0, $this->profit()['net']);

        $this->delete('/seller/cash/'.CashEntry::where('kind', 'transfer')->value('id'))->assertSessionHasNoErrors();
        $this->assertSame([4400.0, 0.0], [Books::accounts($this->shop)['cash'], Books::accounts($this->shop)['bank']]);
        $this->bill('sales', [['name' => 'x', 'quantity' => 1, 'price' => 9]], ['paid' => 9]);
        $this->delete('/seller/cash/'.CashEntry::where('kind', 'sale')->value('id'))->assertSessionHasErrors('entry');
    }

    public function test_online_orders_and_withdrawals_reach_the_books(): void
    {
        $this->settings(['cod_collector' => 'seller']);
        $p = $this->product($this->shop, ['cost_price' => 600, 'is_returnable' => true, 'return_days' => 7]);
        $order = $this->buy($user = $this->person(), [[$p, 1]], 1060)->orders->first();
        $p->update(['cost_price' => 900]);
        $this->get("/account/orders/{$order->id}")->assertInertia(fn (Page $page) => $page->missing('order.items.0.cost'));
        $this->actingAs($this->shop->user);
        foreach (['processing', 'shipped', 'completed'] as $status) {
            $this->post("/seller/orders/{$order->id}/status", ['status' => $status])->assertSessionHasNoErrors();
        }

        // 1,060 in hand, 100 commission owed, and the cost of the day it was ordered
        $this->assertSame(1060.0, Books::accounts($this->shop)['cash']);
        $this->assertSame([960.0, 600.0, 360.0], [$this->profit()['online'], $this->profit()['cost'], $this->profit()['net']]);
        $this->assertSame(-100.0, Books::standing($this->shop)['wallet']);

        $this->actingAs($user)->post("/account/orders/{$order->id}/return", ['reason' => 'x']);
        $this->actingAs($this->shop->user)->post("/seller/orders/{$order->id}/return", ['accept' => true])->assertSessionHasNoErrors();
        $this->assertSame([0.0, 0.0], [Books::accounts($this->shop)['cash'], $this->profit()['net']]);

        $this->shop->update(['payout_method' => 'bkash', 'payout_account' => '01700000000']);
        $this->shop->transactions()->create(['type' => 'adjustment', 'amount' => 1000]);
        $this->post('/seller/wallet/withdraw', ['amount' => 700]);
        $this->assertSame(1000.0, Books::standing($this->shop)['wallet']);
        $this->actingAs($this->admin())->post('/admin/withdrawals/'.$this->shop->withdrawals()->value('id'), ['status' => 'paid', 'note' => 'TRX1'])->assertSessionHasNoErrors();
        $this->assertSame([700.0, 300.0], [Books::accounts($this->shop)['bkash'], Books::standing($this->shop)['wallet']]);
    }

    public function test_what_the_shop_is_worth(): void
    {
        $this->product($this->shop, ['cost_price' => 100, 'stock_quantity' => 4]);
        $this->product($this->shop, ['stock_quantity' => 1]);
        $this->shop->parties()->create(['type' => 'customer', 'name' => 'A', 'opening' => 300]);
        $this->shop->parties()->create(['type' => 'customer', 'name' => 'B', 'opening' => -50]);
        $this->shop->parties()->create(['type' => 'supplier', 'name' => 'C', 'opening' => 200]);
        $s = Books::standing($this->shop);
        $this->assertSame([300.0, 400.0, 250.0, 450.0, 1], [$s['receivable'], $s['stock'], $s['payable'], $s['worth'], $s['uncosted']]);
    }

    public function test_every_page_opens_and_downloads(): void
    {
        $p = $this->product($this->shop, ['cost_price' => 5]);
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 1, 'price' => 10]], ['new_party' => ['name' => '=HYPERLINK("x")']]);
        $this->bill('purchases', [['product_id' => $p->id, 'quantity' => 1, 'price' => 5]], ['paid' => 5]);
        $sale = Bill::where('type', 'sale')->first();
        $buy = Bill::where('type', 'purchase')->first();
        foreach (['sales', 'sales/new', "sales/new?party={$sale->party_id}", "sales/{$sale->id}", 'purchases', 'purchases/new', "purchases/{$buy->id}", "purchases/{$buy->id}/print", 'customers', 'suppliers', "customers/{$sale->party_id}", 'cash', 'cash?kind=expense&account=cash', 'accounts', 'sales?q=S-1&from=2026-01-01'] as $url) {
            $this->get("/seller/$url")->assertOk();
        }
        $this->get("/seller/sales/{$sale->id}/print")->assertInertia(fn (Page $page) => $page->missing('bill.items.0.cost')->where('balance', 10));
        foreach (['sales', 'purchases', 'customers', 'cash', 'accounts'] as $url) {
            $this->assertStringContainsString(',', $this->get("/seller/$url?csv=1")->assertOk()->streamedContent());
        }
        $this->assertStringContainsString("'=HYPERLINK", $this->get('/seller/customers?csv=1')->streamedContent());
        $this->get('/seller/accounts?from=nonsense')->assertSessionHasErrors('from');
    }

    public function test_one_shop_never_sees_the_books_of_another(): void
    {
        $p = $this->product($this->shop);
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 1, 'price' => 10]], ['paid' => 5, 'new_party' => ['name' => 'Mine']]);
        [$bill, $party, $entry] = [Bill::first(), Party::first(), CashEntry::first()];

        $this->actingAs($this->shop()->user);
        foreach (["sales/{$bill->id}", "sales/{$bill->id}/print", "customers/{$party->id}"] as $url) {
            $this->get("/seller/$url")->assertNotFound();
        }
        $this->post("/seller/sales/{$bill->id}/cancel")->assertNotFound();
        $this->post("/seller/sales/{$bill->id}/return", $this->money(['items' => []]))->assertNotFound();
        $this->post("/seller/customers/{$party->id}", ['name' => 'x'])->assertNotFound();
        $this->post("/seller/customers/{$party->id}/pay", $this->money(['amount' => 1]))->assertNotFound();
        $this->delete("/seller/cash/{$entry->id}")->assertNotFound();
        $this->bill('sales', [['name' => 'x', 'quantity' => 1, 'price' => 10]], ['party_id' => $party->id])->assertSessionHasErrors('party_id');
        $this->bill('sales', [['product_id' => $p->id, 'quantity' => 1, 'price' => 10]], ['paid' => 10])->assertSessionHasErrors('items.0.quantity');
        $this->assertSame([], $this->get('/seller/items')->json());
        $this->assertSame([], $this->get('/seller/people')->json());
        $this->actingAs($this->person())->get('/seller/accounts')->assertRedirect('/sell');
    }
}
