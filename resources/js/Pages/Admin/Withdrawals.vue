<script setup>
import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import { dateTime, money } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Tabs from "../../ui/Tabs.vue";

defineProps({ withdrawals: Object, status: String, methods: Object });
const open = ref(false), row = ref(null);
const form = useForm({ status: "paid", note: "" });
const start = (w, s) => { row.value = w; form.clearErrors(); form.status = s; form.note = ""; open.value = true; };
</script>

<template>
    <PageHead title="Withdrawals" />
    <Tabs :value="status" :tabs="[['pending', 'To pay'], ['paid', 'Paid'], ['rejected', 'Refused']]" class="mb-3" />
    <div v-if="withdrawals.data.length" class="table-box"><table>
        <thead><tr><th>Shop</th><th>Send to</th><th>Asked</th><th v-if="status !== 'pending'">Note</th><th class="text-right">Amount</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody><tr v-for="w in withdrawals.data" :key="w.id"><td><b>{{ w.vendor.shop_name }}</b></td><td>{{ methods[w.method] }} <b class="num select-all">{{ w.account }}</b><span v-if="w.account_name" class="block text-mute">{{ w.account_name }}</span></td><td class="num whitespace-nowrap">{{ dateTime(w.created_at) }}</td><td v-if="status !== 'pending'">{{ w.note }}</td><td class="num text-right font-bold">{{ money(w.amount) }}</td><td><div v-if="w.status === 'pending'" class="flex justify-end gap-2"><button class="btn-bad btn-sm" @click="start(w, 'rejected')">Refuse</button><button class="btn btn-sm" @click="start(w, 'paid')">I paid it</button></div></td></tr></tbody>
    </table></div>
    <Empty v-else title="Nothing here" />
    <Pager :data="withdrawals" />
    <Modal v-model="open" :title="form.status === 'paid' ? `Paid ${money(row?.amount)}` : 'Refuse this withdrawal'">
        <form class="grid gap-4" @submit.prevent="form.post(`/admin/withdrawals/${row.id}`, { preserveScroll: true, onSuccess: () => (open = false) })"><Field v-model="form.note" :label="form.status === 'paid' ? 'Transaction ID' : 'Reason, shown to the shop'" required :hint="form.status === 'paid' ? undefined : 'The money goes back to the shop’s wallet.'" :error="form.errors.note" /><button :class="form.status === 'paid' ? 'btn' : 'btn-bad'" :disabled="form.processing">{{ form.status === "paid" ? "Mark as paid" : "Refuse" }}</button></form>
    </Modal>
</template>
