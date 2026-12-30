<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Area;
use App\Models\Checkout;
use Database\Seeders\AreaSeeder;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class CustomerAddressTest extends TestCase
{
    private const CITY = ['name' => 'Karim', 'phone' => '01712345678', 'division' => 'Rajshahi', 'district' => 'Bogura', 'city_corporation' => 'Bogura City Corporation', 'word_number' => 5, 'address' => 'Shatmatha'];

    private const VILLAGE = ['name' => 'Rahima', 'phone' => '01812345678', 'division' => 'Rajshahi', 'district' => 'Bogura', 'upozilla' => 'Sherpur', 'union_name' => 'Khanpur', 'word_number' => 2, 'address' => 'Bazar Road'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AreaSeeder::class);
    }

    private function order(array $address)
    {
        $this->post('/cart', ['product_id' => $this->product($this->shop())->id, 'quantity' => 1]);

        return $this->post('/checkout', [...$address, 'payment_method' => 'cod', 'expected_total' => 1060]);
    }

    public function test_a_customer_saves_and_changes_the_address_on_the_profile(): void
    {
        $user = $this->person();
        $this->actingAs($user)->get('/account/profile')->assertOk();
        $this->post('/account/address', [...self::CITY, 'word_number' => 22])->assertSessionHasErrors('word_number');
        $this->post('/account/address', [...self::CITY, 'city_corporation' => ''])->assertSessionHasErrors('upozilla');
        $this->post('/account/address', [...self::CITY, 'address' => '', 'phone' => '12', 'name' => ''])->assertSessionHasErrors(['address', 'phone', 'name']);
        $this->assertSame(0, Address::count());

        $this->post('/account/address', [...self::CITY, 'phone' => '+880 1712-345678'])->assertSessionHasNoErrors();
        $this->assertSame('Shatmatha, Ward 5, Bogura City Corporation, Bogura, Rajshahi', $user->profileAddress()->first()->full_address);
        $this->assertSame('01712345678', $user->profileAddress()->first()->phone);

        $this->post('/account/address', self::VILLAGE)->assertSessionHasNoErrors();
        $this->assertSame(1, Address::count());
        $this->assertSame('Bazar Road, Ward 2, Khanpur Union, Sherpur, Bogura, Rajshahi', $user->profileAddress()->first()->full_address);

        $id = $user->profileAddress()->value('id');
        $this->actingAs($this->person())->delete("/account/addresses/$id");
        $this->assertSame(1, Address::count());
    }

    public function test_checkout_offers_the_profile_address_and_takes_another_one(): void
    {
        $user = $this->person();
        $this->actingAs($user)->post('/account/address', self::CITY);
        $this->post('/cart', ['product_id' => $this->product($this->shop())->id, 'quantity' => 1]);
        $this->get('/checkout')->assertInertia(fn (Page $p) => $p->where('mine.city_corporation', 'Bogura City Corporation')->where('mine.word_number', '5')->has('addresses', 0)->where('cart.shipping', 60));
        $this->get('/checkout?district=Dhaka')->assertInertia(fn (Page $p) => $p->where('cart.shipping', 120));
        $this->get('/checkout?district=')->assertOk();
        $this->post('/checkout', [...self::CITY, 'payment_method' => 'cod', 'expected_total' => 1060])->assertSessionHasNoErrors();
        $this->assertSame(1, Address::count());

        // Somewhere else, once: the order remembers all of it and the profile stays as it was
        $this->order(self::VILLAGE)->assertSessionHasNoErrors();
        $checkout = Checkout::latest('id')->first();
        $this->assertSame('Bazar Road, Ward 2, Khanpur Union, Sherpur, Bogura, Rajshahi', $checkout->full_address);
        $this->assertSame('Karim', $user->profileAddress()->first()->name);
        $this->assertSame(2, Address::count());
        $id = $checkout->orders->first()->id;
        $this->get("/account/orders/$id")->assertInertia(fn (Page $p) => $p->where('to', $checkout->full_address));
        $this->get("/invoice/$id")->assertInertia(fn (Page $p) => $p->where('order.checkout.full_address', $checkout->full_address));
        $this->actingAs($this->admin())->get("/admin/orders/$id")->assertInertia(fn (Page $p) => $p->where('to', $checkout->full_address));
        $this->actingAs($checkout->orders->first()->vendor->user)->get("/seller/orders/$id")->assertInertia(fn (Page $p) => $p->where('to', $checkout->full_address));
        $this->actingAs($user);

        // The same place again, now for good
        $this->order([...self::VILLAGE, 'save_address' => true])->assertSessionHasNoErrors();
        $this->assertSame('Rahima', $user->profileAddress()->first()->name);
        $this->assertSame(1, Address::count());
    }

    public function test_checkout_refuses_a_place_that_does_not_exist(): void
    {
        $this->actingAs($this->person());
        $this->order([...self::VILLAGE, 'union_name' => 'Nowhere'])->assertSessionHasErrors('union_name');
        $this->order([...self::VILLAGE, 'upozilla' => 'Savar'])->assertSessionHasErrors('upozilla');
        $this->assertSame(0, Checkout::count());
    }

    public function test_a_renamed_union_reaches_saved_addresses_but_not_old_orders(): void
    {
        $user = $this->person();
        $this->actingAs($user);
        $this->order([...self::VILLAGE, 'save_address' => true])->assertSessionHasNoErrors();
        $union = Area::district('Bogura')->children('upazila')->where('name', 'Sherpur')->first()->children('union')->where('name', 'Khanpur')->first();
        $this->actingAs($this->admin())->post("/admin/areas/{$union->id}", ['parent_id' => $union->parent_id, 'name' => 'New Khanpur', 'bn_name' => 'নতুন খানপুর', 'wards' => 9])->assertSessionHasNoErrors();

        $this->assertSame('New Khanpur', $user->profileAddress()->first()->union_name);
        $this->assertSame('Khanpur', Checkout::first()->union_name);
    }
}
