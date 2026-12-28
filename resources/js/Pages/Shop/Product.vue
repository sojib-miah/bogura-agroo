<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { BadgeCheck, BellRing, Check, Heart, MessageCircle, Minus, Play, Plus, RotateCcw, Scale, Share2, ShieldCheck, Truck } from "@lucide/vue";
import { picked, toggleCompare } from "../../lib/compare";
import { count, date, money, shade } from "../../lib/format";
import Countdown from "../../ui/Countdown.vue";
import Field from "../../ui/Field.vue";
import Pic from "../../ui/Pic.vue";
import ProductCard from "../../ui/ProductCard.vue";
import Stars from "../../ui/Stars.vue";
import Vouchers from "../../ui/Vouchers.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ product: Object, shop: Object, shipping: Object, reviews: Array, breakdown: Object, questions: Array, wished: Boolean, following: Boolean, waiting: Boolean, coupons: Array, related: Array, viewed: Array });
const p = computed(() => props.product);
const me = computed(() => usePage().props.auth.user);
const photo = ref(0);
const form = useForm({ product_id: props.product.id, variant_id: null, quantity: 1, buy_now: false });
const variant = computed(() => p.value.variants.find((v) => v.id === form.variant_id));
const price = computed(() => variant.value?.price ?? p.value.price);
const soldOut = computed(() => p.value.stock === "out_of_stock" || variant.value?.available === 0);
const max = computed(() => variant.value ? (variant.value.available ?? 999) : p.value.manage_stock && p.value.stock !== "backorder" ? Math.max(1, p.value.stock_quantity) : 999);

const add = (now) => {
    form.buy_now = now;
    form.post("/cart", { preserveScroll: true });
};
const post = (url) => router.post(url, {}, { preserveScroll: true });
const wish = () => router.post(`/wishlist/${p.value.id}`, {}, { preserveScroll: true });
const copied = ref(false);
const share = async () => {
    const data = { title: p.value.name, url: location.origin + location.pathname };
    if (navigator.share) return navigator.share(data).catch(() => {});
    await navigator.clipboard.writeText(data.url);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
};

// On phones a buy bar follows once the real buttons have scrolled away
const buttons = ref(null);
const away = ref(false);
let eye;
onMounted(() => {
    if (!buttons.value) return;
    // The area reaches far below the screen, so only scrolling past the buttons counts, however fast
    eye = new IntersectionObserver(([e]) => (away.value = !e.isIntersecting), { rootMargin: "0px 0px 100000px 0px" });
    eye.observe(buttons.value);
});
onUnmounted(() => eye?.disconnect());
const quick = (now) => (p.value.variants.length && !form.variant_id ? buttons.value.scrollIntoView({ block: "center", behavior: "smooth" }) : add(now));
const ask = useForm({ question: "" });

const facts = computed(() => {
    const d = p.value, n = (v) => v && Number(v);
    return [
        [t("Brand"), d.brand?.name], [t("Model"), d.model_number], [t("SKU"), d.sku], [t("Part number"), d.part_no], [t("Product code"), d.product_code], [t("Barcode"), d.barcode], [t("HSN code"), d.hsn_code],
        [t("Weight"), n(d.weight) && t(":weight kg", { weight: n(d.weight) })], [t("Size"), n(d.length) && n(d.width) && t(":join cm", { join: [n(d.length), n(d.width), n(d.height)].filter(Boolean).join(" × ") })],
        [t("Warranty"), [d.warranty_duration, t(d.warranty_type)].filter(Boolean).join(", ")], [t("Warranty details"), d.warranty_details],
        ...(d.specs ?? []).map((s) => [s.name, s.value]),
    ].filter(([, v]) => v);
});
</script>

<template>
    <Head :title="p.meta_title || p.name" />
    <div class="wrap pt-5">
        <nav class="mb-4 truncate text-sm text-mute" :aria-label="t('Breadcrumb')">
            <Link href="/products" class="hover:text-leaf">{{ t("Products") }}</Link>
            <template v-if="p.category?.parent"> / <Link :href="`/products?category=${p.category.parent.slug}`" class="hover:text-leaf">{{ p.category.parent.name }}</Link></template>
            <template v-if="p.category"> / <Link :href="`/products?category=${p.category.slug}`" class="hover:text-leaf">{{ p.category.name }}</Link></template>
        </nav>

        <div class="grid items-start gap-7 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:gap-12">
            <div class="lg:sticky lg:top-36">
                <div class="card aspect-square overflow-hidden"><Pic :key="photo" :src="p.images[photo]" :alt="p.name" :icon="p.category?.icon" :tone="shop.id" eager /></div>
                <div v-if="p.images.length > 1" class="no-bar mt-3 flex gap-2.5 overflow-x-auto p-0.5">
                    <button v-for="(src, i) in p.images" :key="src" class="size-18 shrink-0 overflow-hidden rounded-xl border-2" :class="i === photo ? 'border-leaf' : 'border-line'" :aria-label="t('Photo :n', { n: i + 1 })" :aria-pressed="i === photo" @click="photo = i"><Pic :src="src" /></button>
                </div>
                <a v-if="p.video_url" :href="p.video_url" target="_blank" rel="noopener nofollow" class="btn-line btn-sm mt-3"><Play :size="16" />{{ t("Watch the video") }}</a>
            </div>

            <div>
                <p v-if="p.is_best_seller || p.is_new" class="mb-1.5 font-semibold text-rani">{{ p.is_best_seller ? t('Best seller') : t('New') }}</p>
                <h1 class="text-3xl sm:text-4xl">{{ p.name }}</h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-mute">
                    <a v-if="p.reviews_count" href="#reviews" class="inline-flex items-center gap-1.5 hover:text-leaf"><Stars :value="p.rating" />{{ num(p.rating) }} · {{ count(p.reviews_count, ":n review", ":n reviews") }}</a>
                    <span v-if="p.sales_count">{{ t(":salescount sold", { salescount: p.sales_count }) }}</span>
                </p>
                <p v-if="p.short_description" class="mt-3 text-[17px] leading-relaxed">{{ p.short_description }}</p>

                <ul v-if="p.specs?.length" class="mt-3 grid gap-x-6 gap-y-1 sm:grid-cols-2"><li v-for="s in p.specs.slice(0, 6)" :key="s.name"><span class="text-mute">{{ s.name }}:</span> {{ s.value }}</li></ul>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <span class="tag num text-3xl">{{ money(price) }}</span>
                    <span v-if="p.unit !== 'pcs'" class="text-mute">{{ t("per :unit", { unit: t(p.unit) }) }}</span>
                    <template v-if="p.was && !variant?.price || p.was && variant?.price === p.price">
                        <s class="num text-lg text-mute">{{ money(p.was) }}</s><b class="text-rani">{{ t(":off% off", { off: p.off }) }}</b>
                    </template>
                </div>
                <p v-if="p.sale_ends" class="mt-3 flex items-center gap-2 font-medium text-rani">{{ t("Sale ends in") }} <Countdown :key="p.sale_ends" :to="p.sale_ends" /></p>
                <Vouchers :list="coupons" class="mt-4" />
                <p v-if="Number(p.tax_rate)" class="mt-1 text-sm text-mute">{{ p.tax_included ? t('VAT included') : t(':taxrate% VAT added at checkout', { taxrate: Number(p.tax_rate) }) }}</p>

                <fieldset v-if="p.variants.length" class="mt-5">
                    <legend class="mb-2 font-medium">{{ t("Choose an option") }}</legend>
                    <div class="flex flex-wrap gap-2">
                        <button v-for="v in p.variants" :key="v.id" type="button" class="min-h-11 rounded-xl border-2 px-4 font-medium transition disabled:line-through disabled:opacity-45" :class="v.id === form.variant_id ? 'border-leaf bg-leaf-soft' : 'border-line bg-card'" :disabled="v.available === 0" :aria-pressed="v.id === form.variant_id" @click="form.variant_id = v.id; form.quantity = 1; form.clearErrors()">
                            {{ v.name }}<span v-if="v.price !== p.price" class="num ml-1.5 text-mute">{{ money(v.price) }}</span>
                        </button>
                    </div>
                    <p v-if="form.errors.variant_id" class="mt-2 font-medium text-rani" role="alert">{{ form.errors.variant_id }}</p>
                </fieldset>

                <p class="mt-5 font-semibold" :class="soldOut ? 'text-rani' : 'text-leaf'">
                    {{ soldOut ? t('Sold out') : p.stock === "backorder" ? t('Made to order, ships when ready') : max <= 5 ? t('Only :max left', { max }) : t('In stock') }}
                </p>
                <button v-if="p.stock === 'out_of_stock'" class="btn mt-3" :aria-pressed="waiting" @click="post(`/products/${p.id}/alert`)"><component :is="waiting ? Check : BellRing" :size="18" />{{ waiting ? t('We will tell you') : t('Tell me when it is back') }}</button>
                <div v-if="!soldOut" ref="buttons" class="mt-3 flex flex-wrap gap-2.5">
                    <div class="flex items-center rounded-xl border border-line bg-card">
                        <button class="icon-btn" :aria-label="t('One less')" :disabled="form.quantity <= 1" @click="form.quantity--"><Minus :size="17" /></button>
                        <input v-model.number="form.quantity" type="number" min="1" :max="max" class="num w-11 bg-transparent text-center font-semibold outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none" :aria-label="t('Quantity')" />
                        <button class="icon-btn" :aria-label="t('One more')" :disabled="form.quantity >= max" @click="form.quantity++"><Plus :size="17" /></button>
                    </div>
                    <button class="btn-line flex-1 border-leaf! text-leaf" :disabled="form.processing" @click="add(false)">{{ t("Add to cart") }}</button>
                    <button class="btn flex-1" :disabled="form.processing" @click="add(true)">{{ t("Buy now") }}</button>
                </div>
                <p v-if="form.errors.quantity" class="mt-2 font-medium text-rani" role="alert">{{ form.errors.quantity }}</p>
                <div class="mt-3 flex flex-wrap gap-x-5">
                    <button class="inline-flex min-h-10 items-center gap-1.5 font-medium hover:text-leaf" :aria-pressed="wished" @click="wish"><Heart :size="18" :fill="wished ? 'currentColor' : 'none'" :class="{ 'text-rani': wished }" />{{ wished ? t('Saved') : t('Save for later') }}</button>
                    <button class="inline-flex min-h-10 items-center gap-1.5 font-medium hover:text-leaf" :class="{ 'text-leaf': picked.includes(p.id) }" :aria-pressed="picked.includes(p.id)" @click="toggleCompare(p.id)"><Scale :size="18" />{{ picked.includes(p.id) ? t('In comparison') : t('Compare') }}</button>
                    <button class="inline-flex min-h-10 items-center gap-1.5 font-medium hover:text-leaf" @click="share"><Share2 :size="18" />{{ copied ? t('Link copied') : t('Share') }}</button>
                </div>

                <ul class="card mt-5 grid gap-3 p-4">
                    <li class="flex gap-3"><Truck :size="20" class="mt-0.5 shrink-0 text-leaf" /><span v-if="p.free_shipping">{{ t("Free delivery") }}</span><span v-else-if="p.shipping_cost !== null">{{ t("Delivery :shippingcost", { shippingcost: money(p.shipping_cost) }) }}</span><span v-else>{{ t("Delivery :inside inside :district, :outside elsewhere", { inside: money(shipping.inside), district: t(shop.district), outside: money(shipping.outside) }) }}</span></li>
                    <li class="flex gap-3"><RotateCcw :size="20" class="mt-0.5 shrink-0 text-leaf" />{{ p.is_returnable ? t('Return within :returndays days', { returndays: p.return_days || 7 }) : t('This item cannot be returned') }}</li>
                    <li v-if="p.warranty_duration" class="flex gap-3"><ShieldCheck :size="20" class="mt-0.5 shrink-0 text-leaf" />{{ t(":warrantyduration warranty", { warrantyduration: p.warranty_duration }) }}</li>
                </ul>

                <Link :href="`/shop/${shop.slug}`" class="card mt-3 flex items-center gap-3 p-4 transition hover:border-leaf">
                    <span class="size-12 shrink-0 overflow-hidden rounded-full"><Pic v-if="shop.logo" :src="shop.logo" /><b v-else class="grid size-full place-items-center font-sign text-xl text-white" :style="{ background: shade(shop.id) }">{{ shop.shop_name[0] }}</b></span>
                    <span class="min-w-0 flex-1"><b class="flex items-center gap-1 truncate">{{ shop.shop_name }}<BadgeCheck v-if="shop.is_verified" :size="16" class="text-leaf" :aria-label="t('Verified shop')" /></b><span class="text-sm text-mute">{{ t(shop.district) }}<template v-if="shop.total_reviews"> {{ "· " + t(":n stars", { n: Number(shop.rating) }) }}</template></span></span>
                    <span class="link">{{ t("Visit shop") }}</span>
                </Link>
                <div v-if="!shop.mine" class="mt-2.5 grid grid-cols-2 gap-2.5">
                    <Link :href="`/account/messages/${shop.slug}?product=${p.slug}`" class="btn-line px-3!"><MessageCircle :size="18" />{{ t("Message the shop") }}</Link>
                    <button class="btn-line" :aria-pressed="following" @click="post(`/shops/${shop.id}/follow`)"><component :is="following ? Check : Plus" :size="18" />{{ following ? t('Following') : t('Follow') }}</button>
                </div>
            </div>
        </div>

        <div class="mt-12 grid items-start gap-8 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <section v-if="p.html"><h2 class="mb-3 text-2xl">{{ t("About this product") }}</h2><div class="prose-text max-w-[68ch]" v-html="p.html" /></section>
            <section v-if="facts.length">
                <h2 class="mb-3 text-2xl">{{ t("Details") }}</h2>
                <dl class="card divide-y divide-line px-4"><div v-for="[k, v] in facts" :key="k" class="grid grid-cols-[8.5rem_1fr] gap-3 py-2.5"><dt class="text-mute">{{ k }}</dt><dd class="wrap-anywhere">{{ v }}</dd></div></dl>
            </section>
        </div>

        <div class="mt-12 grid items-start gap-8 lg:grid-cols-2">
            <section id="reviews" class="scroll-mt-36">
                <h2 class="mb-3 text-2xl">{{ t("Reviews") }}</h2>
                <p v-if="!reviews.length" class="text-mute">{{ t("No reviews yet. Buyers can write one after delivery.") }}</p>
                <template v-else>
                    <div class="card mb-3 grid gap-1 p-4">
                        <div v-for="n in [5, 4, 3, 2, 1]" :key="n" class="num grid grid-cols-[3.8rem_1fr_2rem] items-center gap-3 text-sm">
                            <span>{{ count(n, ":n star", ":n stars") }}</span><span class="h-2 overflow-hidden rounded-full bg-soft"><i class="block h-full bg-sun" :style="{ width: `${((breakdown[n] ?? 0) / p.reviews_count) * 100}%` }" /></span><span class="text-right">{{ num(breakdown[n] ?? 0) }}</span>
                        </div>
                    </div>
                    <article v-for="r in reviews" :key="r.id" class="border-b border-line py-4 last:border-0">
                        <p class="flex flex-wrap items-center gap-2"><Stars :value="r.rating" :size="15" /><b>{{ r.user?.name }}</b><span class="text-sm text-mute">{{ date(r.created_at) }}</span></p>
                        <p v-if="r.comment" class="mt-1.5 whitespace-pre-line">{{ r.comment }}</p>
                        <p v-if="r.reply" class="mt-2 rounded-xl bg-soft p-3"><b>{{ shop.shop_name }}:</b> {{ r.reply }}</p>
                    </article>
                </template>
            </section>
            <section>
                <h2 class="mb-3 text-2xl">{{ t("Questions") }}</h2>
                <form v-if="me" class="mb-4 grid gap-2.5" @submit.prevent="ask.post(`/questions/${p.id}`, { preserveScroll: true, onSuccess: () => ask.reset() })">
                    <Field v-model="ask.question" type="textarea" :rows="2" required minlength="5" :placeholder="t('Ask the shop about size, delivery or anything else')" :aria-label="t('Your question')" :error="ask.errors.question" />
                    <button class="btn-line justify-self-start" :disabled="ask.processing">{{ t("Ask the shop") }}</button>
                </form>
                <p v-else class="mb-4 text-mute"><Link href="/login" class="link">{{ t("Log in") }}</Link> {{ t("to ask the shop a question.") }}</p>
                <article v-for="q in questions" :key="q.id" class="border-b border-line py-3 last:border-0"><b>{{ q.question }}</b><p class="mt-1 whitespace-pre-line">{{ q.answer }}</p></article>
            </section>
        </div>

        <section v-if="related.length" class="mt-12">
            <h2 class="mb-4 text-2xl">{{ t("More like this") }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6"><ProductCard v-for="r in related" :key="r.id" :p="r" /></div>
        </section>
        <section v-if="viewed.length" class="mt-12">
            <h2 class="mb-4 text-2xl">{{ t("You looked at") }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-6"><ProductCard v-for="r in viewed" :key="r.id" :p="r" /></div>
        </section>
    </div>
    <div v-if="away && !soldOut" class="no-print fixed inset-x-0 bottom-0 z-50 flex items-center gap-2.5 border-t border-line bg-card px-4 pt-2.5 pb-[calc(0.625rem+env(safe-area-inset-bottom))] md:hidden">
        <b class="num mr-auto font-sign text-xl">{{ money(price) }}</b>
        <button class="btn-line border-leaf! px-3! text-leaf" :disabled="form.processing" @click="quick(false)">{{ t("Add to cart") }}</button>
        <button class="btn px-4!" :disabled="form.processing" @click="quick(true)">{{ t("Buy now") }}</button>
    </div>
</template>
