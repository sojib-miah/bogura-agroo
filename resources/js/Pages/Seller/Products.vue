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

defineProps({ products: Object, filters: Object });
const remove = (p) => confirm(`Delete “${p.name}”?`) && router.delete(`/seller/products/${p.id}`, { preserveScroll: true });
</script>

<template>
    <PageHead title="Products"><Search :filters="filters" placeholder="Name or SKU" /><Link href="/seller/products/create" class="btn"><Plus :size="18" />Add product</Link></PageHead>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', 'All'], ['active', 'On sale'], ['inactive', 'Hidden'], ['draft', 'Drafts'], ['low', 'Running low'], ['waiting', 'Waiting for approval']]" />
    <div v-if="products.data.length" class="table-box">
        <table>
            <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Sold</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                <tr v-for="p in products.data" :key="p.id">
                    <td><div class="flex min-w-60 items-center gap-3"><span class="size-12 shrink-0 overflow-hidden rounded-lg"><Pic :src="p.thumbnail" :icon="p.category?.icon" :tone="p.vendor_id" /></span><span><Link :href="`/seller/products/${p.id}/edit`" class="font-semibold hover:text-leaf">{{ p.name }}</Link><span class="block text-mute">{{ p.category?.name }}</span></span></div></td>
                    <td class="num">{{ money(p.price) }}</td>
                    <td class="num"><span :class="{ 'font-bold text-rani': p.manage_stock && p.stock_quantity <= p.low_stock_threshold }">{{ p.manage_stock ? p.stock_quantity : "Not counted" }}</span></td>
                    <td class="num">{{ p.sales_count }}</td>
                    <td><Status v-if="!p.is_approved" value="pending">Waiting for approval</Status><Status v-else :value="p.status" /></td>
                    <td><div class="flex justify-end"><Link :href="`/seller/products/${p.id}/edit`" class="icon-btn" :aria-label="`Edit ${p.name}`"><Pencil :size="17" /></Link><button class="icon-btn text-rani" :aria-label="`Delete ${p.name}`" @click="remove(p)"><Trash2 :size="17" /></button></div></td>
                </tr>
            </tbody>
        </table>
    </div>
    <Empty v-else title="No products here"><p>Add something to sell. A photo, a name and a price are enough to start.</p><Link href="/seller/products/create" class="btn mt-4">Add product</Link></Empty>
    <Pager :data="products" />
</template>
