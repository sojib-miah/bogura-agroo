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

defineProps({ products: Object, filters: Object });
const me = usePage().props.auth.user;
const may = (p) => me.super || me.can.includes(p);
const flag = (p, key) => router.post(`/admin/products/${p.id}/flags`, { [key]: !p[key] }, { preserveScroll: true });
const remove = (p) => confirm(`Delete “${p.name}”?`) && router.delete(`/admin/products/${p.id}`, { preserveScroll: true });
</script>

<template>
    <PageHead title="Products"><Search :filters="filters" placeholder="Product, SKU or shop" /><Link v-if="may('create products')" href="/admin/products/create" class="btn"><Plus :size="18" />Add product</Link></PageHead>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', 'All'], ['waiting', 'To approve'], ['featured', 'Featured'], ['active', 'On sale'], ['inactive', 'Hidden'], ['draft', 'Drafts']]" />
    <div v-if="products.data.length" class="table-box"><table>
        <thead><tr><th>Product</th><th>Shop</th><th class="text-right">Price</th><th class="text-right">Stock</th><th>Status</th><th>Featured</th><th>Best seller</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody><tr v-for="p in products.data" :key="p.id">
            <td><div class="flex min-w-60 items-center gap-3"><span class="size-12 shrink-0 overflow-hidden rounded-lg"><Pic :src="p.thumbnail" :icon="p.category?.icon" :tone="p.vendor_id" /></span><span><b>{{ p.name }}</b><span class="block text-mute">{{ p.category?.name }}</span></span></div></td>
            <td>{{ p.vendor.shop_name }}</td><td class="num text-right">{{ money(p.price) }}</td><td class="num text-right">{{ p.manage_stock ? p.stock_quantity : "–" }}</td>
            <td><Status v-if="p.is_approved" :value="p.status" /><Status v-else value="pending">To approve</Status></td>
            <td><input type="checkbox" :checked="p.is_featured" :disabled="!may('edit products')" :aria-label="`Feature ${p.name}`" @change="flag(p, 'is_featured')" /></td><td><input type="checkbox" :checked="p.is_best_seller" :disabled="!may('edit products')" :aria-label="`Mark ${p.name} as best seller`" @change="flag(p, 'is_best_seller')" /></td>
            <td><div class="flex items-center justify-end"><button v-if="may('edit products')" :class="p.is_approved ? 'btn-line btn-sm' : 'btn btn-sm'" @click="flag(p, 'is_approved')">{{ p.is_approved ? "Take down" : "Approve" }}</button><Link v-if="may('edit products')" :href="`/admin/products/${p.id}/edit`" class="icon-btn" :aria-label="`Edit ${p.name}`"><Pencil :size="17" /></Link><button v-if="may('delete products')" class="icon-btn text-rani" :aria-label="`Delete ${p.name}`" @click="remove(p)"><Trash2 :size="17" /></button></div></td>
        </tr></tbody>
    </table></div>
    <Empty v-else title="No products here" />
    <Pager :data="products" />
</template>
