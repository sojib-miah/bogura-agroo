<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { Printer, TriangleAlert } from "@lucide/vue";
import { date, money } from "../../lib/format";
import { t } from "../../lib/i18n";
import DateRange from "../../ui/DateRange.vue";
import PageHead from "../../ui/PageHead.vue";

const props = defineProps({ profit: Object, standing: Object, from: String, to: String, today: String });
const p = computed(() => props.profit);
// [label, amount, bold]; empty lines are left out
const lines = computed(() => [
    [t("Counter sales"), p.value.sales], [t("Returned at the counter"), -p.value.returns], [t("Dues let go"), -p.value.waived], [t("Online sales, after commission"), p.value.online],
    [t("What the goods cost"), -p.value.cost], [t("Profit on goods"), p.value.gross, true], [t("Other income"), p.value.income],
    ...p.value.expenses.map((e) => [t(e.name), -e.amount]), [t("Bought for use in the shop"), -p.value.used],
].filter(([, n, bold]) => n || bold));
const have = computed(() => [
    [t("Cash, mobile and bank"), props.standing.money, "/seller/cash"], [t("Site wallet"), props.standing.wallet, "/seller/wallet"], [t("Others owe you"), props.standing.receivable, "/seller/customers?status=due"],
    [t("Goods in stock, at cost"), props.standing.stock, "/seller/products"], [t("You owe others"), -props.standing.payable, "/seller/suppliers?status=due"],
]);
const print = () => window.print();
</script>

<template>
    <PageHead :title="t('Profit and accounts')"><button class="btn-line no-print" @click="print"><Printer :size="17" />{{ t("Print") }}</button></PageHead>
    <DateRange :key="from + to" :filters="{ from, to }" :all="false" class="mb-5" />
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <section class="card p-5">
            <p class="num text-mute">{{ date(from) }} – {{ date(to) }}</p>
            <p class="mt-1">{{ p.net < 0 ? t("Net loss") : t("Net profit") }}</p>
            <p class="num font-sign text-5xl font-bold" :class="p.net < 0 ? 'text-rani' : 'text-leaf'">{{ money(Math.abs(p.net)) }}</p>
            <p class="mt-1 text-mute">{{ t("Counter sales: :counter. Online orders delivered: :online.", { counter: p.sales_count, online: p.online_count }) }}</p>
            <dl class="num mt-4 grid gap-2 border-t border-line pt-4">
                <div v-for="[name, n, bold] in lines" :key="name" class="flex justify-between gap-4" :class="{ 'border-y border-line py-2 font-bold': bold }"><dt :class="{ 'text-mute': !bold }">{{ name }}</dt><dd>{{ money(n) }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-line pt-2 text-lg font-bold"><dt>{{ p.net < 0 ? t("Net loss") : t("Net profit") }}</dt><dd>{{ money(p.net) }}</dd></div>
            </dl>
            <p v-if="p.missing" class="mt-4 flex gap-2.5 rounded-xl bg-sun/20 p-3"><TriangleAlert :size="19" class="mt-0.5 shrink-0" /><span>{{ t(":n sold lines have no cost, so the profit looks higher than it is. Fill in “Your cost” on the product, or write down what you buy under Purchases.", { n: p.missing }) }}</span></p>
        </section>
        <section class="card p-5">
            <h2 class="text-xl">{{ t("Where the shop stands now") }}</h2>
            <dl class="num mt-3 grid"><div v-for="[name, n, url] in have" :key="name" class="flex justify-between gap-4 border-b border-line py-2.5"><dt><Link :href="url" class="hover:text-leaf">{{ name }}</Link></dt><dd class="font-bold" :class="{ 'text-rani': n < 0 }">{{ money(n) }}</dd></div><div class="flex items-baseline justify-between gap-4 pt-3 text-lg font-bold"><dt>{{ t("The shop is worth") }}</dt><dd class="font-sign text-2xl">{{ money(standing.worth) }}</dd></div></dl>
            <p v-if="standing.uncosted" class="mt-3 text-sm text-mute">{{ t(":n products in stock have no cost and are counted as zero.", { n: standing.uncosted }) }}</p>
        </section>
    </div>
    <template v-if="p.best.length">
        <h2 class="mt-7 mb-2 text-xl">{{ t("What sold best") }}</h2>
        <div class="table-box"><table class="num"><thead><tr><th>{{ t("Product") }}</th><th class="text-right">{{ t("Sold") }}</th><th class="text-right">{{ t("Sales") }}</th><th class="text-right">{{ t("Profit") }}</th></tr></thead><tbody><tr v-for="(b, i) in p.best" :key="i"><td class="min-w-40 font-semibold">{{ b.name }}</td><td class="text-right">{{ num(b.n) }}</td><td class="text-right">{{ money(b.amount) }}</td><td class="text-right font-bold" :class="b.profit < 0 ? 'text-rani' : 'text-leaf'">{{ money(b.profit) }}</td></tr></tbody></table></div>
    </template>
</template>
