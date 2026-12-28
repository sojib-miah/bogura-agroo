<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\Notice;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Messages between a customer and a shop, seen from either side. */
class ChatController extends Controller
{
    public function customer(Request $request, ?string $shop = null)
    {
        $me = $request->user();
        $vendor = $shop ? $this->shopFor($me, $shop) : null;
        $about = $vendor && $request->product ? $vendor->products()->visible()->where('slug', $request->product)->first(['id', 'name', 'slug']) : null;

        return Inertia::render('Account/Messages', [
            ...$this->thread(['user_id' => $me->id], 'vendor_id', $vendor?->id, fromShop: false),
            'active' => $vendor ? $this->face($vendor) : null,
            'about' => $about,
        ]);
    }

    public function customerSend(Request $request, string $shop)
    {
        $me = $request->user();
        $vendor = $this->shopFor($me, $shop);
        $this->send($request, $vendor, $me, fromShop: false);

        return back();
    }

    public function seller(Request $request, ?User $user = null)
    {
        $vendor = $request->user()->vendor;
        if ($user?->exists) {
            $this->mayWrite($vendor, $user);
        }

        return Inertia::render('Seller/Messages', [
            ...$this->thread(['vendor_id' => $vendor->id], 'user_id', $user?->id, fromShop: true),
            'active' => $user?->exists ? $this->face($user) : null,
        ]);
    }

    public function sellerSend(Request $request, User $user)
    {
        $vendor = $request->user()->vendor;
        $this->mayWrite($vendor, $user);
        $this->send($request, $vendor, $user, fromShop: true);

        return back();
    }

    private function shopFor(User $me, string $slug): Vendor
    {
        $vendor = Vendor::where('slug', $slug)->firstOrFail();
        abort_if($vendor->user_id === $me->id, 404);
        // A closed shop can still be read by people who already wrote to it
        abort_unless($vendor->isApproved() || Message::where(['vendor_id' => $vendor->id, 'user_id' => $me->id])->exists(), 404);

        return $vendor;
    }

    /** A shop may only write to people who wrote first or bought something. */
    private function mayWrite(Vendor $vendor, User $user): void
    {
        abort_unless(Message::where(['vendor_id' => $vendor->id, 'user_id' => $user->id])->exists()
            || $vendor->orders()->where('user_id', $user->id)->exists(), 404);
    }

    private function send(Request $request, Vendor $vendor, User $customer, bool $fromShop): void
    {
        $data = $request->validate(['body' => 'required|string|max:2000', 'product_id' => 'nullable|integer']);
        $product = $data['product_id'] ?? null;
        $mine = ['vendor_id' => $vendor->id, 'user_id' => $customer->id, 'from_shop' => $fromShop];

        // Only the first unread message rings the bell
        $quiet = Message::where($mine)->whereNull('read_at')->exists();
        Message::create([...$mine, 'body' => trim($data['body']), 'product_id' => $product && $vendor->products()->whereKey($product)->exists() ? $product : null]);

        if (! $quiet) {
            $text = mb_strimwidth(trim($data['body']), 0, 100, '…');
            $fromShop
                ? $customer->notify(new Notice('Message from :name', $text, "/account/messages/{$vendor->slug}", ['name' => $vendor->shop_name]))
                : $vendor->user->notify(new Notice('Message from :name', $text, "/seller/messages/{$customer->id}", ['name' => $customer->name]));
        }
    }

    /** The list of conversations, and the messages of the open one. */
    private function thread(array $mine, string $other, ?int $activeId, bool $fromShop): array
    {
        if ($activeId) {
            Message::where($mine)->where($other, $activeId)->where('from_shop', ! $fromShop)->whereNull('read_at')->update(['read_at' => now()]);
        }

        $latest = Message::whereIn('id', Message::where($mine)->selectRaw('max(id)')->groupBy($other))
            ->with($fromShop ? 'user:id,name,image' : 'vendor:id,shop_name,slug,logo')->latest('id')->limit(100)->get();
        $unread = Message::where($mine)->where('from_shop', ! $fromShop)->whereNull('read_at')->selectRaw("$other as k, count(*) as n")->groupBy($other)->pluck('n', 'k');

        return [
            'threads' => $latest->map(fn ($m) => [
                ...$this->face($fromShop ? $m->user : $m->vendor),
                'last' => mb_strimwidth($m->body, 0, 60, '…'), 'at' => $m->created_at, 'unread' => $unread[$m->$other] ?? 0,
            ]),
            'messages' => $activeId ? Message::where($mine)->where($other, $activeId)->with('product:id,name,slug')->latest('id')->limit(100)->get()
                ->reverse()->values()->map(fn ($m) => [...$m->only(['id', 'body', 'created_at', 'product']), 'mine' => $m->from_shop === $fromShop, 'seen' => (bool) $m->read_at]) : [],
        ];
    }

    private function face(User|Vendor $who): array
    {
        return $who instanceof Vendor
            ? ['id' => $who->id, 'key' => $who->slug, 'name' => $who->shop_name, 'image' => $who->logo, 'url' => "/shop/{$who->slug}"]
            : ['id' => $who->id, 'key' => (string) $who->id, 'name' => $who->name, 'image' => $who->image, 'url' => null];
    }
}
