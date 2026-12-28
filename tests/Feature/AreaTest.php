<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Area;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\AreaSeeder;
use Tests\TestCase;

class AreaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AreaSeeder::class);
    }

    private function open(array $address)
    {
        return $this->actingAs($this->person())->post('/sell', ['shop_name' => fake()->unique()->company(), 'division' => 'Rajshahi', 'district' => 'Bogura', ...$address]);
    }

    public function test_the_seeder_knows_the_whole_country_and_can_run_twice(): void
    {
        $this->seed(AreaSeeder::class);
        $this->assertEquals(['division' => 8, 'district' => 64, 'upazila' => 503, 'union' => 4550, 'city' => 13, 'pouroshova' => 332],
            Area::selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type')->all());

        // The same divisions and districts as the delivery settings use
        foreach (config('marketplace.districts') as $division => $districts) {
            $parent = Area::where('type', 'division')->where('name', $division)->firstOrFail();
            $this->assertEqualsCanonicalizing($districts, $parent->children('district')->pluck('name')->all());
        }
        $this->assertSame(0, Area::where('type', 'upazila')->whereNotIn('id', Area::where('type', 'union')->select('parent_id'))->count());
        $this->assertSame(0, Area::whereIn('type', ['union', 'city', 'pouroshova'])->whereNull('wards')->count());
    }

    public function test_the_form_gets_the_areas_of_one_district(): void
    {
        $areas = $this->get('/areas?district=Bogura')->assertOk()->json();
        $this->assertContains('Sherpur', array_column($areas['upazilas'], 'name'));
        $this->assertSame([['name' => 'Bogura City Corporation', 'bn_name' => 'বগুড়া সিটি কর্পোরেশন', 'wards' => 21]], $areas['cities']);
        $this->assertNotEmpty($areas['upazilas'][0]['unions']);
        $this->get('/areas?district=Nowhere')->assertOk()->assertJsonPath('upazilas', []);
        $this->get('/areas?district[]=x')->assertOk();
    }

    public function test_a_shop_needs_one_real_place_in_its_district(): void
    {
        $this->open([])->assertSessionHasErrors('upozilla');
        $this->open(['upozilla' => 'Savar'])->assertSessionHasErrors('upozilla');
        $this->open(['upozilla' => 'Sherpur', 'union_name' => 'Nowhere'])->assertSessionHasErrors('union_name');
        $this->open(['city_corporation' => 'Bogura City Corporation', 'word_number' => 22])->assertSessionHasErrors('word_number');
        $this->open(['pouroshova' => 'Sherpur', 'word_number' => 10])->assertSessionHasErrors('word_number');
        $this->open(['division' => 'Dhaka', 'upozilla' => 'Sherpur'])->assertSessionHasErrors('district');
        $this->open(['district' => ['x']])->assertSessionHasErrors('district');
        $this->assertSame(0, Vendor::count());

        $this->open(['city_corporation' => 'Bogura City Corporation', 'word_number' => 21, 'upozilla' => 'Sherpur', 'union_name' => 'x'])->assertSessionHasErrors('union_name');
        $this->open(['city_corporation' => 'Bogura City Corporation', 'word_number' => 21, 'address' => 'Shatmatha'])->assertSessionHasNoErrors();
        $this->assertSame('Shatmatha, Ward 21, Bogura City Corporation, Bogura, Rajshahi, Bangladesh', Vendor::first()->fresh()->full_address);
    }

    public function test_the_address_follows_the_language(): void
    {
        $union = Area::where('type', 'upazila')->where('name', 'Sherpur')->where('parent_id', Area::district('Bogura')->id)->first()->children('union')->first();
        $this->open(['upozilla' => 'Sherpur', 'union_name' => $union->name, 'word_number' => 3])->assertSessionHasNoErrors();
        app()->setLocale('bn');
        $this->assertSame("ওয়ার্ড ৩, {$union->bn_name} ইউনিয়ন, শেরপুর, বগুড়া, রাজশাহী, বাংলাদেশ", Vendor::first()->fresh()->full_address);
    }

    private function at(string $type, string $name): Area
    {
        return Area::where('type', $type)->where('name', $name)->firstOrFail();
    }

    public function test_an_admin_adds_edits_and_deletes_areas(): void
    {
        $this->actingAs($this->admin());
        $bogura = $this->at('district', 'Bogura');
        foreach (['/admin/areas', "/admin/areas?in={$bogura->id}", "/admin/areas?in={$bogura->id}&type=pouroshova", '/admin/areas?q=শেরপুর', '/admin/areas?q=nothing-like-it'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/areas?in='.$this->at('city', 'Bogura City Corporation')->id)->assertNotFound();

        $this->post('/admin/areas', ['type' => 'pouroshova', 'parent_id' => $bogura->id, 'name' => 'Newtown', 'bn_name' => 'নতুন শহর', 'wards' => 12])->assertSessionHasNoErrors();
        $new = $this->at('pouroshova', 'Newtown');
        $this->assertContains(['name' => 'Newtown', 'bn_name' => 'নতুন শহর', 'wards' => 12], $this->get('/areas?district=Bogura')->json('pouroshovas'));

        $this->post('/admin/areas', ['type' => 'pouroshova', 'parent_id' => $bogura->id, 'name' => 'Newtown', 'bn_name' => 'x', 'wards' => 9])->assertSessionHasErrors('name');
        $this->post('/admin/areas', ['type' => 'pouroshova', 'parent_id' => $bogura->parent_id, 'name' => 'A', 'bn_name' => 'x', 'wards' => 9])->assertSessionHasErrors('parent_id');
        $this->post('/admin/areas', ['type' => 'city', 'parent_id' => $bogura->id, 'name' => 'A', 'bn_name' => 'x', 'wards' => 0])->assertSessionHasErrors('wards');
        $this->post('/admin/areas', ['type' => 'planet', 'name' => 'A', 'bn_name' => 'x'])->assertSessionHasErrors('type');

        $this->delete("/admin/areas/{$new->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($new);
        $this->delete("/admin/areas/{$bogura->id}")->assertSessionHasErrors('area');

        // Running the seeder again must not undo what the admin did
        $this->post('/admin/areas/'.$this->at('division', 'Sylhet')->id, ['name' => 'Sylhet East', 'bn_name' => 'সিলেট পূর্ব'])->assertSessionHasNoErrors();
        $this->seed(AreaSeeder::class);
        $this->at('division', 'Sylhet East');
    }

    public function test_shops_and_saved_addresses_follow_a_renamed_or_moved_area(): void
    {
        $shop = $this->shop(['upozilla' => 'Sherpur', 'union_name' => 'Khanpur']);
        $other = $this->shop(['division' => 'Dhaka', 'district' => 'Dhaka', 'upozilla' => 'Savar']);
        $address = Address::create(['user_id' => $shop->user_id, 'name' => 'A', 'phone' => '01712345678', 'division' => 'Rajshahi', 'district' => 'Bogura', 'address' => 'x']);
        $this->actingAs($this->admin());
        $district = $this->at('district', 'Bogura');
        $upazila = $district->children('upazila')->where('name', 'Sherpur')->first();

        $this->delete("/admin/areas/{$upazila->children('union')->where('name', 'Khanpur')->value('id')}")->assertSessionHasErrors('area');
        $this->post("/admin/areas/{$upazila->id}", ['parent_id' => $district->id, 'name' => 'Sherpur Bogura', 'bn_name' => 'শেরপুর বগুড়া'])->assertSessionHasNoErrors();
        $this->post("/admin/areas/{$district->id}", ['parent_id' => $this->at('division', 'Rangpur')->id, 'name' => 'Bogra', 'bn_name' => 'বগুড়া নতুন'])->assertSessionHasNoErrors();

        $this->assertSame(['Rangpur', 'Bogra', 'Sherpur Bogura', 'Khanpur'], array_values($shop->fresh()->only(['division', 'district', 'upozilla', 'union_name'])));
        $this->assertSame(['Rangpur', 'Bogra'], array_values($address->fresh()->only(['division', 'district'])));
        $this->assertSame('Savar', $other->fresh()->upozilla);
        $this->assertContains('Bogra', Area::districts()['Rangpur']);

        // A name the dictionary has never seen is still shown in Bangla
        $this->withUnencryptedCookie('lang', 'bn')->get('/')->assertSee('id="area-names"', false);
        $this->assertStringContainsString('বগুড়া নতুন', $shop->fresh()->full_address);
    }

    public function test_only_people_with_the_permission_manage_areas(): void
    {
        $this->actingAs(User::where('email', 'subadmin@gmail.com')->first());
        $this->get('/admin/areas')->assertForbidden();
        $this->post('/admin/areas', ['type' => 'division', 'name' => 'X', 'bn_name' => 'X'])->assertForbidden();
        $this->delete('/admin/areas/1')->assertForbidden();
    }

    public function test_a_union_can_have_its_own_number_of_wards(): void
    {
        $upazila = $this->at('district', 'Bogura')->children('upazila')->where('name', 'Sherpur')->first();
        $upazila->children('union')->where('name', 'Khanpur')->update(['wards' => 12]);
        $place = ['upozilla' => 'Sherpur', 'union_name' => 'Khanpur'];
        $this->open([...$place, 'word_number' => 13])->assertSessionHasErrors('word_number');
        $this->open([...$place, 'word_number' => 12])->assertSessionHasNoErrors();
    }
}
