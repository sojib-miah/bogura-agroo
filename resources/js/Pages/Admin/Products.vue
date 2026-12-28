<script setup>
import { Link, router, usePage } from "@inertiajs/vue3";
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { money } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Pic from "../../ui/Pic.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";
import Tabs from "../../ui/Tabs.vue";
import { t } from "../../lib/i18n";

defineProps({ products: Object, filters: Object });
const me = usePage().props.auth.user;
const may = (p) => me.super || me.can.includes(p);
const flag = (p, key) => router.post(`/admin/products/${p.id}/flags`, { [key]: !p[key] }, { preserveScroll: true });
const remove = (p) => confirm(t("Delete “:name”?", { name: p.name })) && router.delete(`/admin/products/${p.id}`, { preserveScroll: true });
</script>

<template>
    <PageHead :title="t('Products')"><Search :filters="filters" :placeholder="t('Product, SKU or shop')" /><Link v-if="may('create products')" href="/admin/products/create" class="btn"><Plus :size="18" />{{ t("Add product") }}</Link></PageHead>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', t('All')], ['waiting', t('To approve')], ['featured', t('Featured')], ['active', t('On sale')], ['inactive', t('Hidden')], ['draft', t('Drafts')]]" />
    <div v-if="products.data.length" class="table-box"><table>
        <thead><tr><th>{{ t("Product") }}</th><th>{{ t("Shop") }}</th><th class="text-right">{{ t("Price") }}</th><th class="text-right">{{ t("Stock") }}</th><th>{{ t("Status") }}</th><th>{{ t("Featured") }}</th><th>{{ t("Best seller") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="p in products.data" :key="p.id">
            <td><div class="flex min-w-60 items-center gap-3"><span class="size-12 shrink-0 overflow-hidden rounded-lg"><Pic :src="p.thumbnail" :icon="p.category?.icon" :tone="p.vendor_id" /></span><span><b>{{ p.name }}</b><span class="block text-mute">{{ p.category?.name }}</span></span></div></td>
            <td>{{ p.vendor.shop_name }}</td><td class="num text-right">{{ money(p.price) }}</td><td class="num text-right">{{ p.manage_stock ? num(p.stock_quantity) : "–" }}</td>
            <td><Status v-if="p.is_approved" :value="p.status" /><Status v-else value="pending">{{ t("To approve") }}</Status></td>
            <td><input type="checkbox" :checked="p.is_featured" :disabled="!may('edit products')" :aria-label="t('Feature :name', { name: p.name })" @change="flag(p, 'is_featured')" /></td><td><input type="checkbox" :checked="p.is_best_seller" :disabled="!may('edit products')" :aria-label="t('Mark :name as best seller', { name: p.name })" @change="flag(p, 'is_best_seller')" /></td>
            <td><div class="flex items-center justify-end"><button v-if="may('edit products')" :class="p.is_approved ? 'btn-line btn-sm' : 'btn btn-sm'" @click="flag(p, 'is_approved')">{{ p.is_approved ? t('Take down') : t('Approve') }}</button><Link v-if="may('edit products')" :href="`/admin/products/${p.id}/edit`" class="icon-btn" :aria-label="t('Edit :name', { name: p.name })"><Pencil :size="17" /></Link><button v-if="may('delete products')" class="icon-btn text-rani" :aria-label="t('Delete :name', { name: p.name })" @click="remove(p)"><Trash2 :size="17" /></button></div></td>
        </tr></tbody>
    </table></div>
    <Empty v-else :title="t('No products here')" />
    <Pager :data="products" />
</template>
