<script setup>
import { router } from "@inertiajs/vue3";
import { dateTime, money } from "../../lib/format";
import { complain } from "../../lib/toast";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Tabs from "../../ui/Tabs.vue";

defineProps({ payments: Object, status: String });
const check = (p, ok) => confirm(ok ? `Did ${money(p.total)} with ID ${p.payment_trx} arrive?` : "Refuse this payment and cancel its orders?") && router.post(`/admin/payments/${p.id}`, { ok }, { preserveScroll: true, onError: complain });
</script>

<template>
    <PageHead title="Payments" />
    <p class="-mt-2 mb-3 text-mute">Match each transaction ID with your bKash, Nagad or Rocket statement before you approve it.</p>
    <Tabs :value="status" :tabs="[['pending', 'To check'], ['paid', 'Approved'], ['failed', 'Refused']]" class="mb-3" />
    <div v-if="payments.data.length" class="table-box"><table>
        <thead><tr><th>Checkout</th><th>Customer</th><th>Method</th><th>Sent from</th><th>Transaction ID</th><th class="text-right">Amount</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody><tr v-for="p in payments.data" :key="p.id"><td class="num whitespace-nowrap"><b>{{ p.number }}</b><span class="block text-mute">{{ dateTime(p.created_at) }}, {{ p.orders_count }} {{ p.orders_count === 1 ? "order" : "orders" }}</span></td><td>{{ p.name }}<span class="num block text-mute">{{ p.phone }}</span></td><td class="capitalize">{{ p.payment_method }}</td><td class="num">{{ p.payment_sender }}</td><td class="num font-bold select-all">{{ p.payment_trx }}</td><td class="num text-right font-bold">{{ money(p.total) }}</td><td><div v-if="status === 'pending'" class="flex justify-end gap-2"><button class="btn-bad btn-sm" @click="check(p, false)">Refuse</button><button class="btn btn-sm" @click="check(p, true)">Approve</button></div></td></tr></tbody>
    </table></div>
    <Empty v-else title="Nothing to check" />
    <Pager :data="payments" />
</template>
