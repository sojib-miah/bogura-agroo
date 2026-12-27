<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { CircleCheckBig } from "@lucide/vue";
import { date, money } from "../../lib/format";
import AccountNav from "../../ui/AccountNav.vue";
import Empty from "../../ui/Empty.vue";
import Pager from "../../ui/Pager.vue";
import Pic from "../../ui/Pic.vue";
import Status from "../../ui/Status.vue";
import Tabs from "../../ui/Tabs.vue";

defineProps({ orders: Object, placed: String, status: String });
</script>

<template>
    <Head title="Orders" />
    <AccountNav>
        <section v-if="placed" class="mb-5 flex gap-4 rounded-2xl bg-leaf-soft p-5">
            <CircleCheckBig :size="30" class="shrink-0 text-leaf" />
            <div><h1 class="text-2xl">Order placed</h1><p class="mt-1">Reference <b class="num">{{ placed }}</b>. Each shop packs its own parcel, so you may see more than one order below.</p></div>
        </section>
        <h1 v-else class="mb-3 text-3xl">Orders</h1>
        <Tabs :value="status" :tabs="[['', 'All'], ['pending', 'Waiting'], ['processing', 'Packing'], ['shipped', 'On the way'], ['completed', 'Delivered'], ['cancelled', 'Cancelled']]" class="mb-3" />
        <div v-if="orders.data.length" class="grid gap-3">
            <Link v-for="o in orders.data" :key="o.id" :href="`/account/orders/${o.id}`" class="card flex flex-wrap items-center gap-x-5 gap-y-3 p-4 transition hover:border-leaf">
                <div class="flex -space-x-4"><span v-for="i in o.items.slice(0, 3)" :key="i.id" class="size-14 overflow-hidden rounded-xl border-2 border-card"><Pic :src="i.thumbnail" :tone="o.vendor.id" /></span></div>
                <div class="min-w-0 flex-1 basis-52"><b class="line-clamp-1">{{ o.items.map((i) => i.product_name).join(", ") }}</b><span class="num text-sm text-mute">{{ o.order_number }} · {{ o.vendor.shop_name }} · {{ date(o.created_at) }}</span></div>
                <Status v-if="o.checkout.payment_status === 'pending'" value="pending">Checking payment</Status>
                <Status :value="o.refund_status === 'due' ? 'due' : o.status" />
                <b class="num font-sign text-lg">{{ money(o.total) }}</b>
            </Link>
        </div>
        <Empty v-else title="No orders here"><Link href="/products" class="btn mt-2">Browse products</Link></Empty>
        <Pager :data="orders" />
    </AccountNav>
</template>
