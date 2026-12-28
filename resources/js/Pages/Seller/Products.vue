<script setup>
import { Link, router } from "@inertiajs/vue3";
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
const remove = (p) => confirm(t("Delete “:name”?", { name: p.name })) && router.delete(`/seller/products/${p.id}`, { preserveScroll: true });
</script>

<template>
    <PageHead :title="t('Products')"><Search :filters="filters" :placeholder="t('Name or SKU')" /><Link href="/seller/products/create" class="btn"><Plus :size="18" />{{ t("Add product") }}</Link></PageHead>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', t('All')], ['active', t('On sale')], ['inactive', t('Hidden')], ['draft', t('Drafts')], ['low', t('Running low')], ['waiting', t('Waiting for approval')]]" />
    <div v-if="products.data.length" class="table-box">
        <table>
            <thead><tr><th>{{ t("Product") }}</th><th>{{ t("Price") }}</th><th>{{ t("Stock") }}</th><th>{{ t("Sold") }}</th><th>{{ t("Status") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
            <tbody>
                <tr v-for="p in products.data" :key="p.id">
                    <td><div class="flex min-w-60 items-center gap-3"><span class="size-12 shrink-0 overflow-hidden rounded-lg"><Pic :src="p.thumbnail" :icon="p.category?.icon" :tone="p.vendor_id" /></span><span><Link :href="`/seller/products/${p.id}/edit`" class="font-semibold hover:text-leaf">{{ p.name }}</Link><span class="block text-mute">{{ p.category?.name }}</span></span></div></td>
                    <td class="num">{{ money(p.price) }}</td>
                    <td class="num"><span :class="{ 'font-bold text-rani': p.manage_stock && p.stock_quantity <= p.low_stock_threshold }">{{ p.manage_stock ? num(p.stock_quantity) : t('Not counted') }}</span></td>
                    <td class="num">{{ num(p.sales_count) }}</td>
                    <td><Status v-if="!p.is_approved" value="pending">{{ t("Waiting for approval") }}</Status><Status v-else :value="p.status" /></td>
                    <td><div class="flex justify-end"><Link :href="`/seller/products/${p.id}/edit`" class="icon-btn" :aria-label="t('Edit :name', { name: p.name })"><Pencil :size="17" /></Link><button class="icon-btn text-rani" :aria-label="t('Delete :name', { name: p.name })" @click="remove(p)"><Trash2 :size="17" /></button></div></td>
                </tr>
            </tbody>
        </table>
    </div>
    <Empty v-else :title="t('No products here')"><p>{{ t("Add something to sell. A photo, a name and a price are enough to start.") }}</p><Link href="/seller/products/create" class="btn mt-4">{{ t("Add product") }}</Link></Empty>
    <Pager :data="products" />
</template>
