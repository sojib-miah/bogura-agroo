<script setup>
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { date, money } from "../../lib/format";
import Bars from "../../ui/Bars.vue";
import PageHead from "../../ui/PageHead.vue";
import Stat from "../../ui/Stat.vue";
import Status from "../../ui/Status.vue";

const props = defineProps({ stats: Object, todo: Array, chart: Array, orders: Array });
const me = usePage().props.auth.user;
const waiting = computed(() => props.todo.filter((t) => t.count && (me.super || me.can.includes(t.can))));
</script>

<template>
    <PageHead title="Dashboard" />
    <section v-if="waiting.length" class="mb-5 flex flex-wrap gap-2.5" aria-label="Waiting for you"><Link v-for="t in waiting" :key="t.label" :href="t.url" class="flex items-center gap-2.5 rounded-xl bg-sun py-2 pr-4 pl-3 font-semibold text-[#2b1c00] hover:brightness-105"><b class="num grid h-7 min-w-7 place-items-center rounded-full bg-[#2b1c00] px-1.5 text-sm text-white">{{ t.count }}</b>{{ t.label }}</Link></section>
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Stat label="Commission earned" :value="money(stats.commission)" :note="`${money(stats.month)} this month`" /><Stat label="Sold on the site" :value="money(stats.sales)" :note="`${stats.orders} orders in all`" />
        <Stat :label="stats.owed < 0 ? 'Shops owe you' : 'You owe the shops'" :value="money(Math.abs(stats.owed))" note="All wallets together" /><Stat label="Open shops" :value="stats.shops" :note="`${stats.products} products, ${stats.customers} customers`" />
    </div>
    <Bars :data="chart" label="Commission" />
    <h2 class="mt-6 mb-2 text-xl">Latest orders</h2>
    <div class="card divide-y divide-line"><Link v-for="o in orders" :key="o.id" :href="`/admin/orders/${o.id}`" class="flex flex-wrap items-center gap-x-4 gap-y-1 p-3.5 hover:bg-soft"><span class="min-w-0 flex-1 basis-52"><b>{{ o.checkout?.name }}, {{ o.checkout?.district }}</b><span class="num block text-sm text-mute">{{ o.order_number }} · {{ o.vendor.shop_name }} · {{ date(o.created_at) }}</span></span><Status :value="o.status" /><b class="num">{{ money(o.total) }}</b></Link><p v-if="!orders.length" class="p-5 text-mute">No orders yet.</p></div>
</template>
