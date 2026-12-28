<script setup>
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { BadgeCheck, Check, Globe, Mail, MapPin, MessageCircle, Phone, Plus, Star } from "@lucide/vue";
import { clean, count, date, img, shade } from "../../lib/format";
import Field from "../../ui/Field.vue";
import Empty from "../../ui/Empty.vue";
import Pager from "../../ui/Pager.vue";
import ProductCard from "../../ui/ProductCard.vue";
import Vouchers from "../../ui/Vouchers.vue";

const props = defineProps({ shop: Object, products: Object, shopCategories: Array, filters: Object, following: Boolean, coupons: Array });
const f = ref({ q: "", category: "", sort: "new", ...props.filters });
const follow = () => router.post(`/shops/${props.shop.id}/follow`, {}, { preserveScroll: true });
const go = () => router.get(`/shop/${props.shop.slug}`, clean({ ...f.value, sort: f.value.sort === "new" ? "" : f.value.sort }), { preserveState: true, preserveScroll: true });
</script>

<template>
    <Head :title="shop.shop_name" />
    <div :style="{ '--shade': shade(shop.id) }">
        <img v-if="shop.banner" :src="img(shop.banner)" alt="" class="h-40 w-full object-cover sm:h-64" />
        <header class="wrap flex flex-wrap items-center gap-5 pt-6">
            <img v-if="shop.logo" :src="img(shop.logo)" alt="" class="size-22 rounded-full border-3 object-cover" style="border-color: var(--shade)" />
            <span v-else class="grid size-22 place-items-center rounded-full font-sign text-4xl font-bold text-white" style="background: var(--shade)" aria-hidden="true">{{ shop.shop_name[0] }}</span>
            <div class="min-w-0 flex-1 basis-72">
                <h1 class="text-3xl sm:text-4xl">{{ shop.shop_name }} <BadgeCheck v-if="shop.is_verified" :size="24" class="inline text-leaf" :aria-label="t('Verified shop')" /></h1>
                <p class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-mute">
                    <span v-if="shop.total_reviews" class="inline-flex items-center gap-1"><Star :size="16" class="text-sun" fill="currentColor" />{{ num(Number(shop.rating)) }} ({{ num(shop.total_reviews) }})</span>
                    <span class="inline-flex items-center gap-1"><MapPin :size="16" />{{ shop.full_address }}</span>
                    <a v-if="shop.phone" :href="`tel:${shop.phone}`" class="inline-flex items-center gap-1 hover:text-leaf"><Phone :size="16" />{{ shop.phone }}</a>
                    <a v-if="shop.email" :href="`mailto:${shop.email}`" class="inline-flex items-center gap-1 hover:text-leaf"><Mail :size="16" />{{ shop.email }}</a>
                    <a v-if="shop.website" :href="shop.website" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-1 hover:text-leaf"><Globe :size="16" />{{ t("Website") }}</a>
                    <span v-if="shop.followers" class="num">{{ count(shop.followers, ":n follower", ":n followers") }}</span>
                    <span>{{ t("Here since :since", { since: date(shop.since) }) }}</span>
                </p>
            </div>
            <div v-if="!shop.mine" class="flex gap-2">
                <button :class="following ? 'btn-line' : 'btn'" :aria-pressed="following" @click="follow"><component :is="following ? Check : Plus" :size="18" />{{ following ? t('Following') : t('Follow') }}</button>
                <Link :href="`/account/messages/${shop.slug}`" class="btn-line"><MessageCircle :size="18" />{{ t("Message") }}</Link>
            </div>
        </header>
        <div class="wrap">
            <div v-if="shop.html" class="prose-text mt-4 max-w-[68ch]" v-html="shop.html" />
            <Vouchers :list="coupons" class="mt-5" />
            <form class="mt-7 mb-4 grid gap-2.5 sm:grid-cols-[1fr_auto_auto]" role="search" @submit.prevent="go">
                <Field v-model="f.q" type="search" :placeholder="t('Search in :shopname', { shopname: shop.shop_name })" :aria-label="t('Search in :shopname', { shopname: shop.shop_name })" @search="go" />
                <Field v-model="f.category" type="select" :aria-label="t('Category')" :options="shopCategories.map((c) => [c.slug, c.name])" @change="go"><option value="">{{ t("All categories") }}</option></Field>
                <Field v-model="f.sort" type="select" :aria-label="t('Sort by')" :options="[['new', t('Newest first')], ['popular', t('Most bought')], ['rating', t('Best rated')], ['price', t('Price: low to high')], ['price-desc', t('Price: high to low')]]" @change="go" />
            </form>
            <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5"><ProductCard v-for="p in products.data" :key="p.id" :p="p" /></div>
            <Empty v-else :title="t('Nothing here yet')"><p>{{ t("No products match. Try another search.") }}</p></Empty>
            <Pager :data="products" />
        </div>
    </div>
</template>
