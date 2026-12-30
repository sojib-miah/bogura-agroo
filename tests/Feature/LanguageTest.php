<?php

namespace Tests\Feature;

use App\Models\CashEntry;
use App\Models\User;
use App\Services\Guide;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    private function words(): array
    {
        return json_decode(file_get_contents(lang_path('bn.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_the_switch_changes_the_language_everywhere(): void
    {
        $this->get('/')->assertSee('<html lang="en">', false);
        $this->from('/shops')->get('/lang/bn')->assertRedirect('/shops')->assertPlainCookie('lang', 'bn');
        $this->get('/lang/xx')->assertNotFound();

        $this->withUnencryptedCookie('lang', 'bn');
        $this->get('/')->assertSee('<html lang="bn">', false);
        $this->get('/nope')->assertNotFound()->assertSee('<html lang="bn">', false);
        $this->get('/page/terms')->assertInertia(fn (Page $p) => $p->where('title', 'ব্যবহারের শর্তাবলি'));
        $this->get('/help')->assertInertia(fn (Page $p) => $p->where('guide.title', 'কেনাকাটার গাইড'));
        $this->post('/login', ['login' => ''])->assertSessionHasErrors(['login' => 'ইমেইল বা ফোন নম্বর দিতে হবে।']);
        $this->post('/login', ['login' => 'a@b.c', 'password' => 'x'])->assertSessionHasErrors(['login' => 'ইমেইল বা ফোন নম্বরের সাথে পাসওয়ার্ড মেলেনি।']);

        $this->withUnencryptedCookie('lang', 'nonsense')->get('/')->assertSee('<html lang="en">', false);
    }

    public function test_what_people_type_is_never_translated(): void
    {
        $product = $this->product($this->shop(), ['name' => 'Orders']);
        $this->withUnencryptedCookie('lang', 'bn')->get("/product/{$product->slug}")->assertInertia(fn (Page $p) => $p->where('product.name', 'Orders'));
    }

    public function test_every_text_has_bangla(): void
    {
        $words = $this->words();
        $text = '(?:"((?:[^"\\\\]|\\\\.)*)"|\'((?:[^\'\\\\]|\\\\.)*)\')';
        $missing = [];
        $check = function (string $pattern, string $code) use ($words, &$missing) {
            preg_match_all($pattern, $code, $found, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
            foreach ($found as $m) {
                foreach (array_filter(array_slice($m, 1), fn ($x) => $x !== null) as $key) {
                    $key = str_replace(['&quot;'], '"', stripcslashes($key));
                    isset($words[$key]) || $missing[] = $key;
                }
            }
        };

        foreach (File::allFiles(resource_path('js')) as $file) {
            if ($file->getFilename() !== 'i18n.js') {
                $check('/(?<![\w.$])t\(\s*'.$text.'/u', $file->getContents());
                $check('/(?<![\w.$])count\([^"\'`]*?,\s*'.$text.',\s*'.$text.'/u', $file->getContents());
            }
        }
        foreach ([...File::allFiles(app_path()), new \SplFileInfo(base_path('bootstrap/app.php'))] as $file) {
            $code = file_get_contents($file->getPathname());
            $check('/__\(\'((?:[^\'\\\\]|\\\\.)*)\'/u', $code);
            $check('/new Notice\(\'([^\']+)\'/u', $code);
        }

        // Names of cash lines and CSV headings reach the page through a variable
        $check('/\'([A-Z][a-z][^\'\\\\\/]*)\'/u', file_get_contents(app_path('Http/Controllers/Seller/BooksController.php')));
        $missing = [...$missing, ...array_diff(CashEntry::CATEGORIES, array_keys($words))];

        $this->assertSame([], array_values(array_unique($missing)));
        foreach (config('marketplace.districts') as $division => $districts) {
            $this->assertEmpty(array_diff([$division, ...$districts], array_keys($words)));
        }
        $this->assertEmpty(array_diff(config('marketplace.units'), array_keys($words)));
    }

    public function test_a_translation_keeps_every_placeholder(): void
    {
        $names = fn ($s) => collect(preg_match_all('/:[a-z]+/', $s, $m) ? $m[0] : [])->sort()->values()->all();
        foreach ($this->words() as $en => $bn) {
            if (! str_contains($en, ':actionText')) {
                $this->assertSame($names($en), $names($bn), $en);
            }
        }
    }

    public function test_the_guides_name_buttons_the_way_the_page_does(): void
    {
        app()->setLocale('bn');
        foreach (['customer', 'seller', 'admin'] as $name) {
            $guide = Guide::read($name);
            $this->assertNotEmpty($guide['sections']);
            preg_match_all('/<strong>([^<]*)<\/strong>/', implode(array_column($guide['sections'], 'html')), $bold);
            $this->assertSame([], array_values(array_diff(preg_grep('/\p{Bengali}/u', $bold[1], PREG_GREP_INVERT), ['Add to Home screen', 'Install app'])));
        }
    }

    public function test_notices_are_stored_once_and_shown_in_either_language(): void
    {
        $order = $this->buy($user = $this->person(), [[$this->product($this->shop()), 1]], 1060)->orders->first();
        $this->actingAs($order->vendor->user)->post("/seller/orders/{$order->id}/status", ['status' => 'processing'])->assertSessionHasNoErrors();
        $data = User::find($user->id)->notifications()->first()->data;

        $this->assertSame('Order :order is being packed', $data['title']);
        $this->assertSame($order->order_number, $data['put']['order']);
        $this->assertArrayHasKey($data['title'], $this->words());
    }

    public function test_the_information_pages_are_ready_and_the_admin_can_replace_them(): void
    {
        foreach (['about', 'returns', 'terms', 'privacy'] as $page) {
            foreach (['en', 'bn'] as $lang) {
                $this->withUnencryptedCookie('lang', $lang)->get("/page/$page")->assertOk()->assertDontSee('{site}')
                    ->assertInertia(fn (Page $p) => $p->component('Shop/Page')->where('text.ready', true)->has('text.sections.3'));
            }
        }

        $this->settings(['page_terms' => "Short intro\n\n## Mine\nOwn **Orders** text <script>x</script>"]);
        $this->get('/page/terms')->assertInertia(fn (Page $p) => $p->where('text.ready', false)->where('text.sections.0.title', 'Mine')
            ->where('text.sections.0.html', fn ($html) => str_contains($html, '<strong>Orders</strong>') && ! str_contains($html, '<script')));
    }
}
