<script setup>
import { Link } from "@inertiajs/vue3";
import { Plus } from "@lucide/vue";
import { billName } from "../../lib/books";
import { date, money } from "../../lib/format";
import { t } from "../../lib/i18n";
import DateRange from "../../ui/DateRange.vue";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";

const props = defineProps({ kind: String, bills: Object, total: Number, filters: Object });
const sale = props.kind === "sales";
</script>

<template>
    <PageHead :title="sale ? t('Counter sales') : t('Purchases')"><Search :filters="filters" :placeholder="t('Bill number, name or product')" /><Link :href="`/seller/${kind}/new`" class="btn"><Plus :size="18" />{{ sale ? t("New sale") : t("New purchase") }}</Link></PageHead>
    <DateRange :filters="filters" class="mb-4" />
    <template v-if="bills.data.length">
        <p class="mb-3 text-lg">{{ sale ? t("Sold, after returns:") : t("Bought, after returns:") }} <b class="num text-leaf">{{ money(total) }}</b></p>
        <div class="table-box"><table><thead><tr><th>{{ t("Bill") }}</th><th>{{ t("Date") }}</th><th>{{ sale ? t("Customer") : t("Supplier") }}</th><th class="text-right">{{ t("Total") }}</th><th class="text-right">{{ t("Paid then") }}</th></tr></thead><tbody>
            <tr v-for="b in bills.data" :key="b.id" :class="{ 'opacity-60': b.cancelled_at }">
                <td class="whitespace-nowrap"><Link :href="`/seller/${kind}/${b.id}`" class="link num">{{ b.ref }}</Link><Status v-if="b.cancelled_at" value="cancelled" class="ml-2" /><span v-else-if="b.type !== 'sale' && b.type !== 'purchase'" class="block text-mute">{{ billName(b.type) }}</span></td>
                <td class="num whitespace-nowrap">{{ date(b.date) }}</td>
                <td><Link v-if="b.party" :href="`/seller/${sale ? 'customers' : 'suppliers'}/${b.party.id}`" class="hover:text-leaf">{{ b.party.name }}</Link><span v-else class="text-mute">{{ t("Without a name") }}</span></td>
                <td class="num text-right font-bold" :class="{ 'line-through': b.cancelled_at }">{{ money(b.total) }}</td>
                <td class="num text-right" :class="{ 'text-rani': !b.cancelled_at && b.type !== 'waiver' && Math.abs(b.paid ?? 0) < b.total }">{{ b.cancelled_at || b.type === "waiver" ? "" : money(Math.abs(b.paid ?? 0)) }}</td>
            </tr>
        </tbody></table></div>
        <Pager :data="bills" />
    </template>
    <Empty v-else :title="t('No bills here yet')"><p>{{ sale ? t("Sales you make in your shop or over the phone go here. Orders from the site stay under Orders.") : t("Write down what you buy to resell. The stock goes up and the cost of each product is worked out for you.") }}</p></Empty>
</template>
