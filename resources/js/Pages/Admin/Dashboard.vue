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
const waiting = computed(() => props.todo.filter((x) => x.count && (me.super || me.can.includes(x.can))));
</script>

<template>
    <PageHead :title="t('Dashboard')" />
    <section v-if="waiting.length" class="mb-5 flex flex-wrap gap-2.5" :aria-label="t('Waiting for you')"><Link v-for="x in waiting" :key="x.label" :href="x.url" class="flex items-center gap-2.5 rounded-xl bg-sun py-2 pr-4 pl-3 font-semibold text-[#2b1c00] hover:brightness-105"><b class="num grid h-7 min-w-7 place-items-center rounded-full bg-[#2b1c00] px-1.5 text-sm text-white">{{ num(x.count) }}</b>{{ t(x.label) }}</Link></section>
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Stat :label="t('Commission earned')" :value="money(stats.commission)" :note="t(':month this month', { month: money(stats.month) })" /><Stat :label="t('Sold on the site')" :value="money(stats.sales)" :note="t(':orders orders in all', { orders: stats.orders })" />
        <Stat :label="stats.owed < 0 ? t('Shops owe you') : t('You owe the shops')" :value="money(Math.abs(stats.owed))" :note="t('All wallets together')" /><Stat :label="t('Open shops')" :value="stats.shops" :note="t(':products products, :customers customers', { products: stats.products, customers: stats.customers })" />
    </div>
    <Bars :data="chart" :label="t('Commission')" />
    <h2 class="mt-6 mb-2 text-xl">{{ t("Latest orders") }}</h2>
    <div class="card divide-y divide-line"><Link v-for="o in orders" :key="o.id" :href="`/admin/orders/${o.id}`" class="flex flex-wrap items-center gap-x-4 gap-y-1 p-3.5 hover:bg-soft"><span class="min-w-0 flex-1 basis-52"><b>{{ o.checkout?.name }}, {{ t(o.checkout?.district) }}</b><span class="num block text-sm text-mute">{{ o.order_number }} · {{ o.vendor.shop_name }} · {{ date(o.created_at) }}</span></span><Status :value="o.status" /><b class="num">{{ money(o.total) }}</b></Link><p v-if="!orders.length" class="p-5 text-mute">{{ t("No orders yet.") }}</p></div>
</template>
