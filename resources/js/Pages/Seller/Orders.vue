<script setup>
import { Link } from "@inertiajs/vue3";
import { dateTime, money } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";
import Tabs from "../../ui/Tabs.vue";

defineProps({ orders: Object, filters: Object, base: String });
</script>

<template>
    <PageHead title="Orders"><Search :filters="filters" placeholder="Order number, name or phone" /></PageHead>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', 'All'], ['pending', 'Waiting'], ['processing', 'Packing'], ['shipped', 'On the way'], ['completed', 'Delivered'], ['cancelled', 'Cancelled'], ['returns', 'Return requests'], ...(base === '/admin' ? [['refunds', 'Refunds due']] : [])]" />
    <div v-if="orders.data.length" class="table-box">
        <table>
            <thead><tr><th>Order</th><th>Customer</th><th v-if="base === '/admin'">Shop</th><th>Status</th><th>Payment</th><th class="text-right">Total</th><th class="text-right">Commission</th></tr></thead>
            <tbody>
                <tr v-for="o in orders.data" :key="o.id" class="hover:bg-soft">
                    <td class="num whitespace-nowrap"><Link :href="`${base}/orders/${o.id}`" class="link">{{ o.order_number }}</Link><span class="block text-mute">{{ dateTime(o.created_at) }} · {{ o.items_count }} {{ o.items_count === 1 ? "item" : "items" }}</span></td>
                    <td><b>{{ o.checkout?.name }}</b><span class="num block text-mute">{{ o.checkout?.phone }}, {{ o.checkout?.district }}</span></td>
                    <td v-if="base === '/admin'">{{ o.vendor.shop_name }}</td>
                    <td><Status :value="o.return_status === 'requested' ? 'requested' : o.status" /></td>
                    <td><span class="capitalize">{{ o.checkout?.payment_method === "cod" ? "COD" : o.checkout?.payment_method }}</span> <Status v-if="o.checkout?.payment_status === 'pending'" value="pending">Checking</Status><Status v-else-if="o.refund_status" :value="o.refund_status" /><Status v-else :value="o.checkout?.payment_status" /></td>
                    <td class="num text-right font-bold">{{ money(o.total) }}</td><td class="num text-right">{{ money(o.commission_amount) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <Empty v-else title="No orders here" />
    <Pager :data="orders" />
</template>
