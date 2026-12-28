<script setup>
import { Link, router } from "@inertiajs/vue3";
import { date } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Stars from "../../ui/Stars.vue";
defineProps({ reviews: Object });
</script>

<template>
    <PageHead :title="t('Reviews')" />
    <div v-if="reviews.data.length" class="card divide-y divide-line"><article v-for="r in reviews.data" :key="r.id" class="flex flex-wrap items-start gap-3 p-4" :class="{ 'opacity-55': !r.is_visible }"><div class="flex-1 basis-72"><p class="flex flex-wrap items-center gap-2 text-sm text-mute"><Stars :value="r.rating" :size="14" />{{ r.user.name }}, {{ date(r.created_at) }}, <Link :href="`/product/${r.product.slug}`" class="link">{{ r.product.name }}</Link> {{ t("from :shopname", { shopname: r.vendor.shop_name }) }}</p><p class="mt-1 whitespace-pre-line">{{ r.comment || t('No comment') }}</p></div><button class="btn-line btn-sm" @click="router.post(`/admin/reviews/${r.id}`, {}, { preserveScroll: true })">{{ r.is_visible ? t('Hide') : t('Show again') }}</button></article></div>
    <Empty v-else :title="t('No reviews yet')" />
    <Pager :data="reviews" />
</template>
