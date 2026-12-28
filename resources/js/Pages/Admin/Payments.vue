<script setup>
import { router } from "@inertiajs/vue3";
import { count, dateTime, money, payName } from "../../lib/format";
import { complain } from "../../lib/toast";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Tabs from "../../ui/Tabs.vue";
import { t } from "../../lib/i18n";

defineProps({ payments: Object, status: String });
const check = (p, ok) => confirm(ok ? t("Did :total with ID :paymenttrx arrive?", { total: money(p.total), paymenttrx: p.payment_trx }) : t("Refuse this payment and cancel its orders?")) && router.post(`/admin/payments/${p.id}`, { ok }, { preserveScroll: true, onError: complain });
</script>

<template>
    <PageHead :title="t('Payments')" />
    <p class="-mt-2 mb-3 text-mute">{{ t("Match each transaction ID with your bKash, Nagad or Rocket statement before you approve it.") }}</p>
    <Tabs :value="status" :tabs="[['pending', t('To check')], ['paid', t('Approved')], ['failed', t('Refused')]]" class="mb-3" />
    <div v-if="payments.data.length" class="table-box"><table>
        <thead><tr><th>{{ t("Checkout") }}</th><th>{{ t("Customer") }}</th><th>{{ t("Method") }}</th><th>{{ t("Sent from") }}</th><th>{{ t("Transaction ID") }}</th><th class="text-right">{{ t("Amount") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="p in payments.data" :key="p.id"><td class="num whitespace-nowrap"><b>{{ p.number }}</b><span class="block text-mute">{{ dateTime(p.created_at) }}, {{ count(p.orders_count, ":n order", ":n orders") }}</span></td><td>{{ p.name }}<span class="num block text-mute">{{ p.phone }}</span></td><td>{{ payName(p.payment_method) }}</td><td class="num">{{ p.payment_sender }}</td><td class="num font-bold select-all">{{ p.payment_trx }}</td><td class="num text-right font-bold">{{ money(p.total) }}</td><td><div v-if="status === 'pending'" class="flex justify-end gap-2"><button class="btn-bad btn-sm" @click="check(p, false)">{{ t("Refuse") }}</button><button class="btn btn-sm" @click="check(p, true)">{{ t("Approve") }}</button></div></td></tr></tbody>
    </table></div>
    <Empty v-else :title="t('Nothing to check')" />
    <Pager :data="payments" />
</template>
