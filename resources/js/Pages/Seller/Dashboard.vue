<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { CircleCheck, Circle, Plus, ReceiptText } from "@lucide/vue";
import { date, money } from "../../lib/format";
import Bars from "../../ui/Bars.vue";
import PageHead from "../../ui/PageHead.vue";
import Stat from "../../ui/Stat.vue";
import Status from "../../ui/Status.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ stats: Object, chart: Array, orders: Array, low: Array, steps: Object });
const setup = computed(() => [
    [t("Add your address and phone"), props.steps.details, "/seller/settings"], [t("Upload a logo"), props.steps.logo, "/seller/settings"],
    [t("Say where to send your money"), props.steps.payout, "/seller/settings"], [t("Add your first product"), props.steps.product, "/seller/products/create"],
]);
</script>

<template>
    <PageHead :title="t('Dashboard')"><Link href="/seller/sales/new" class="btn-sun"><ReceiptText :size="18" />{{ t("New sale") }}</Link><Link href="/seller/products/create" class="btn"><Plus :size="18" />{{ t("Add product") }}</Link></PageHead>
    <section v-if="setup.some(([, done]) => !done)" class="card mb-5 p-5">
        <h2 class="mb-2 text-xl">{{ t("Get your shop ready") }}</h2>
        <ul class="grid gap-x-6 sm:grid-cols-2"><li v-for="[text, done, url] in setup" :key="text" class="flex min-h-9 items-center gap-2.5"><component :is="done ? CircleCheck : Circle" :size="19" :class="done ? 'text-leaf' : 'text-mute'" /><s v-if="done" class="text-mute">{{ text }}</s><Link v-else :href="url" class="link">{{ text }}</Link></li></ul>
    </section>
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <Stat :label="t('In your wallet')" :value="money(stats.balance)" :note="stats.balance < 0 ? t('You owe this to the platform') : t('Ready to withdraw')" />
        <Stat :label="t('Earned so far')" :value="money(stats.earned)" :note="t('After :commission commission', { commission: money(stats.commission) })" />
        <Stat :label="t('Sold so far')" :value="money(stats.sales)" :note="t('Delivered orders')" />
        <Stat :label="t('Orders to pack')" :value="stats.open" :note="t(':products products in the shop', { products: stats.products })" />
    </div>
    <Bars :data="chart" :label="t('Your earnings')" />
    <div class="mt-5 grid items-start gap-5 lg:grid-cols-[1.6fr_1fr]">
        <section>
            <h2 class="mb-2 text-xl">{{ t("Latest orders") }}</h2>
            <div class="card divide-y divide-line">
                <Link v-for="o in orders" :key="o.id" :href="`/seller/orders/${o.id}`" class="flex items-center gap-3 p-3.5 hover:bg-soft"><span class="min-w-0 flex-1"><b class="block truncate">{{ o.checkout?.name }}, {{ t(o.checkout?.district) }}</b><span class="num text-sm text-mute">{{ o.order_number }} · {{ date(o.created_at) }}</span></span><Status :value="o.status" /><b class="num">{{ money(o.total) }}</b></Link>
                <p v-if="!orders.length" class="p-5 text-mute">{{ t("Orders appear here as soon as someone buys.") }}</p>
            </div>
        </section>
        <section>
            <h2 class="mb-2 text-xl">{{ t("Running low") }}</h2>
            <div class="card divide-y divide-line">
                <Link v-for="p in low" :key="p.id" :href="`/seller/products/${p.id}/edit`" class="flex items-center gap-3 p-3.5 hover:bg-soft"><span class="min-w-0 flex-1 truncate">{{ p.name }}</span><b class="num" :class="{ 'text-rani': p.stock_quantity <= 0 }">{{ num(p.stock_quantity) }} {{ t(p.unit) }}</b></Link>
                <p v-if="!low.length" class="p-5 text-mute">{{ t("Everything is well stocked.") }}</p>
            </div>
        </section>
    </div>
</template>
