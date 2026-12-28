<script setup>
import { computed, watchEffect } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { X } from "@lucide/vue";
import { compareUrl, picked } from "../../lib/compare";
import { money } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import Pic from "../../ui/Pic.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ products: Array });
// Follow the address, so a shared link works and products that are gone drop out
watchEffect(() => (picked.value = props.products.map((p) => p.id)));
const stock = { in_stock: t("In stock"), low_stock: t("Almost gone"), backorder: t("Made to order"), out_of_stock: t("Sold out") };
const rows = computed(() => {
    const names = [...new Set(props.products.flatMap((p) => Object.keys(p.facts)))];
    return [
        [t("Stock"), props.products.map((p) => stock[p.stock])],
        [t("Rating"), props.products.map((p) => (p.reviews ? t(":rating from :reviews", { rating: p.rating, reviews: p.reviews }) : null))],
        ...names.map((n) => [n, props.products.map((p) => p.facts[n])]),
    ].filter(([, values]) => values.some(Boolean));
});
const drop = (id) => router.get(compareUrl(props.products.map((p) => p.id).filter((x) => x !== id)), {}, { replace: true, preserveScroll: true });
</script>

<template>
    <Head :title="t('Compare products')" />
    <div class="wrap pt-6">
        <h1 class="mb-5 text-3xl">{{ t("Compare products") }}</h1>
        <div v-if="products.length" class="table-box"><table class="table-fixed" :style="{ minWidth: `${140 + products.length * 190}px` }">
            <thead><tr><td class="w-32"><span class="sr-only">{{ t("Detail") }}</span></td><td v-for="p in products" :key="p.id" class="align-top!">
                <div class="relative">
                    <button class="icon-btn absolute! top-0 right-0 z-10 bg-card!" :aria-label="t('Remove :name', { name: p.name })" @click="drop(p.id)"><X :size="18" /></button>
                    <div class="mb-3 aspect-square max-w-44 overflow-hidden rounded-xl"><Pic :src="p.thumbnail" :icon="p.icon" :tone="p.shop.id" /></div>
                    <Link :href="`/product/${p.slug}`" class="block font-semibold hover:text-leaf">{{ p.name }}</Link>
                    <span class="num mt-1 block font-sign text-xl font-bold">{{ money(p.price) }}</span><s v-if="p.was" class="num text-mute">{{ money(p.was) }}</s>
                    <span class="mt-0.5 block text-mute">{{ p.shop.name }}</span>
                </div>
            </td></tr></thead>
            <tbody><tr v-for="[name, values] in rows" :key="name"><th scope="row" class="whitespace-normal!">{{ name }}</th><td v-for="(v, i) in values" :key="i" class="wrap-anywhere">{{ v || t('Not given') }}</td></tr></tbody>
        </table></div>
        <Empty v-else :title="t('Nothing to compare yet')"><p>{{ t("Press the scales on up to four products, then come back here.") }}</p><Link href="/products" class="btn mt-4">{{ t("Browse products") }}</Link></Empty>
    </div>
</template>
