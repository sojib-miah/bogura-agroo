<script setup>
import { Link } from "@inertiajs/vue3";
import { count, dateTime, money, payName } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";
import Tabs from "../../ui/Tabs.vue";

defineProps({ orders: Object, filters: Object, base: String });
</script>

<template>
    <PageHead :title="t('Orders')"><Search :filters="filters" :placeholder="t('Order number, name or phone')" /></PageHead>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', t('All')], ['pending', t('Waiting')], ['processing', t('Packing')], ['shipped', t('On the way')], ['completed', t('Delivered')], ['cancelled', t('Cancelled')], ['returns', t('Return requests')], ...(base === '/admin' ? [['refunds', t('Refunds due')]] : [])]" />
    <div v-if="orders.data.length" class="table-box">
        <table>
            <thead><tr><th>{{ t("Order") }}</th><th>{{ t("Customer") }}</th><th v-if="base === '/admin'">{{ t("Shop") }}</th><th>{{ t("Status") }}</th><th>{{ t("Payment") }}</th><th class="text-right">{{ t("Total") }}</th><th class="text-right">{{ t("Commission") }}</th></tr></thead>
            <tbody>
                <tr v-for="o in orders.data" :key="o.id" class="hover:bg-soft">
                    <td class="num whitespace-nowrap"><Link :href="`${base}/orders/${o.id}`" class="link">{{ o.order_number }}</Link><span class="block text-mute">{{ dateTime(o.created_at) }} · {{ count(o.items_count, ":n item", ":n items") }}</span></td>
                    <td><b>{{ o.checkout?.name }}</b><span class="num block text-mute">{{ o.checkout?.phone }}, {{ t(o.checkout?.district) }}</span></td>
                    <td v-if="base === '/admin'">{{ o.vendor.shop_name }}</td>
                    <td><Status :value="o.return_status === 'requested' ? 'requested' : o.status" /></td>
                    <td><span>{{ o.checkout?.payment_method === "cod" ? t('COD') : payName(o.checkout?.payment_method) }}</span> <Status v-if="o.checkout?.payment_status === 'pending'" value="pending">{{ t("Checking") }}</Status><Status v-else-if="o.refund_status" :value="o.refund_status" /><Status v-else :value="o.checkout?.payment_status" /></td>
                    <td class="num text-right font-bold">{{ money(o.total) }}</td><td class="num text-right">{{ money(o.commission_amount) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <Empty v-else :title="t('No orders here')" />
    <Pager :data="orders" />
</template>
