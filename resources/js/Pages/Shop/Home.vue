<script setup>
import { computed } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { ArrowRight, BadgeCheck, Banknote, MessageCircle, RotateCcw } from "@lucide/vue";
import { icon } from "../../lib/icons";
import { img } from "../../lib/format";
import Countdown from "../../ui/Countdown.vue";
import Pic from "../../ui/Pic.vue";
import ProductCard from "../../ui/ProductCard.vue";
import ShopCard from "../../ui/ShopCard.vue";
import Slider from "../../ui/Slider.vue";
import Vouchers from "../../ui/Vouchers.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ banners: Array, shops: Array, flash: Array, flashEnds: String, coupons: Array, viewed: Array, deals: Array, featured: Array, best: Array, fresh: Array, brands: Array });
const site = usePage().props.site;
const rows = [
    [t("Picked for you"), props.featured, "/products"],
    [t("Good prices today"), props.deals, "/products?deals=1"],
    [t("What people buy most"), props.best, "/products?sort=popular"],
    [t("Just added"), props.fresh, "/products?sort=new"],
].filter(([, list]) => list.length);

const colours = ["#0a3d2f", "#8c1038", "#173f7d", "#6a3200"];
const slides = computed(() => {
    const list = props.banners.length ? props.banners : [{ id: 0, title: t(site.tagline) || site.name, link: "/products" }];
    const pool = [...new Map([...props.flash, ...props.featured, ...props.fresh].map((p) => [p.id, p])).values()];
    // A banner without a photo shows three real products instead
    return list.map((b, i) => ({ ...b, colour: colours[i % colours.length], items: b.image || pool.length < 3 ? [] : [0, 1, 2].map((n) => pool[(i * 3 + n) % pool.length]) }));
});
const outside = (link) => /^https?:/.test(link ?? "");
const promises = [
    ...(site.pay_cod ? [[Banknote, t("Cash on delivery"), t("Pay when it reaches you")]] : []),
    [MessageCircle, t("Talk to the shop"), t("Ask before you buy")],
    [BadgeCheck, t("Checked shops"), t("Look for the green badge")],
    [RotateCcw, t("Clear returns"), t("Shown on every product")],
];
</script>

<template>
    <Head />
    <h1 class="sr-only">{{ site.name }}. {{ t(site.tagline) }}</h1>

    <div class="wrap pt-4">
        <Slider :label="t('Offers')" :auto="6000" dots arrows="px-3" class="overflow-hidden rounded-2xl">
            <component :is="!b.link ? 'div' : outside(b.link) ? 'a' : Link" v-for="(b, i) in slides" :key="b.id" :href="b.link || undefined" class="relative flex min-h-80 w-full shrink-0 snap-start justify-between gap-6 overflow-hidden px-6 py-10 text-white sm:min-h-110 sm:px-18 sm:py-14" :style="{ background: b.colour }">
                <img v-if="b.image" :src="img(b.image)" alt="" class="absolute inset-0 size-full object-cover" :loading="i ? 'lazy' : 'eager'" />
                <span v-if="b.image" class="absolute inset-0 bg-linear-to-r from-black/70 to-black/5" />
                <span class="relative max-w-xl">
                    <b class="block font-sign text-[clamp(2rem,5vw,3.4rem)] leading-[1.08] font-extrabold">{{ b.title }}</b>
                    <span v-if="b.subtitle" class="mt-3 block text-lg text-white/90">{{ b.subtitle }}</span>
                    <span v-if="b.link" class="btn-sun mt-6">{{ b.link === "/sell" ? t('Open a shop') : t('Shop now') }}</span>
                </span>
                <span v-if="b.items.length" class="relative hidden items-start gap-3 lg:flex" aria-hidden="true">
                    <span v-for="(p, n) in b.items" :key="p.id" class="w-36 overflow-hidden rounded-xl bg-card text-ink" :class="n === 1 ? 'mt-10' : 'mt-3'"><span class="block aspect-square"><Pic :src="p.thumbnail" :icon="p.icon" :tone="p.shop.id" eager /></span><span class="block truncate p-2.5 text-sm font-medium">{{ p.name }}</span></span>
                </span>
            </component>
        </Slider>

        <section v-if="shops.length" class="mt-6 rounded-2xl bg-leaf-soft p-4 sm:mt-8 sm:p-6">
            <div class="mb-3.5 flex items-end justify-between gap-4">
                <h2 class="text-2xl sm:text-3xl">{{ t("Shops") }}</h2>
                <Link href="/shops" class="link inline-flex shrink-0 items-center gap-1" :aria-label="t('See all: :title', { title: t('Shops') })">{{ t("See all") }}<ArrowRight :size="17" /></Link>
            </div>
            <Slider :label="t('Shops')" :auto="4500" arrows="-mx-11" track="gap-3 rounded-2xl"><ShopCard v-for="s in shops" :key="s.id" :s="s" class="w-70 shrink-0 snap-start" /></Slider>
        </section>
    </div>

    <div class="wrap grid grid-cols-[minmax(0,1fr)] gap-11 pt-8">
        <ul class="card grid grid-cols-2 gap-x-3 gap-y-4 p-4 lg:grid-cols-4">
            <li v-for="[glyph, title, text] in promises" :key="title" class="flex items-center gap-3"><component :is="glyph" :size="26" :stroke-width="1.7" class="shrink-0 text-leaf" /><span class="leading-tight"><b>{{ title }}</b><span class="block text-sm text-mute">{{ text }}</span></span></li>
        </ul>

        <nav class="grid grid-cols-4 gap-x-2 gap-y-5 sm:grid-cols-6 xl:grid-cols-12" :aria-label="t('Browse by category')">
            <Link v-for="c in $page.props.categories" :key="c.id" :href="`/products?category=${c.slug}`" class="group grid content-start justify-items-center gap-2 text-center text-sm font-medium">
                <span class="grid size-15 place-items-center overflow-hidden rounded-2xl border border-line bg-card text-leaf transition group-hover:border-leaf group-hover:bg-leaf group-hover:text-leaf-ink">
                    <img v-if="c.image" :src="img(c.image)" alt="" loading="lazy" class="size-full object-cover" />
                    <component :is="icon(c.icon)" v-else :size="26" :stroke-width="1.6" />
                </span>{{ c.name }}
            </Link>
        </nav>

        <section v-if="flash.length">
            <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                <h2 class="text-2xl sm:text-3xl">{{ t("Flash sale") }}</h2>
                <span class="flex items-center gap-2 text-mute">{{ t("First one ends in") }} <Countdown :key="flashEnds" :to="flashEnds" /></span>
                <Link href="/products?deals=1" class="link ml-auto inline-flex items-center gap-1">{{ t("See all") }}<ArrowRight :size="17" /></Link>
            </div>
            <Slider :label="t('Flash sale products')" track="gap-3 sm:gap-4"><ProductCard v-for="p in flash" :key="p.id" :p="p" class="w-44 shrink-0 snap-start sm:w-48" /></Slider>
        </section>

        <section v-if="coupons.length"><h2 class="mb-4 text-2xl sm:text-3xl">{{ t("Vouchers") }}</h2><Vouchers :list="coupons" /></section>

        <section v-for="[title, list, url] in rows" :key="title">
            <div class="mb-4 flex items-end justify-between gap-4">
                <h2 class="text-2xl sm:text-3xl">{{ title }}</h2>
                <Link :href="url" class="link inline-flex shrink-0 items-center gap-1" :aria-label="t('See all: :title', { title })">{{ t("See all") }}<ArrowRight :size="17" /></Link>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-6"><ProductCard v-for="p in list" :key="p.id" :p="p" /></div>
        </section>

        <section v-if="viewed.length">
            <h2 class="mb-4 text-2xl sm:text-3xl">{{ t("You looked at") }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-6"><ProductCard v-for="p in viewed" :key="p.id" :p="p" /></div>
        </section>

        <section v-if="brands.length">
            <h2 class="mb-4 text-2xl sm:text-3xl">{{ t("Brands") }}</h2>
            <div class="flex flex-wrap gap-2.5">
                <Link v-for="b in brands" :key="b.id" :href="`/products?brand=${b.slug}`" class="card flex h-14 items-center px-6 font-sign text-lg font-bold transition hover:border-leaf">
                    <img v-if="b.logo" :src="img(b.logo)" :alt="b.name" loading="lazy" class="max-h-9 max-w-28 object-contain" /><template v-else>{{ b.name }}</template>
                </Link>
            </div>
        </section>
    </div>
</template>
