<script setup>
import { computed, ref } from "vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { Pencil, Plus, Printer, Trash2 } from "@lucide/vue";
import { accountList, accountName, billName, billUrl } from "../../lib/books";
import { date, money } from "../../lib/format";
import { t } from "../../lib/i18n";
import { complain } from "../../lib/toast";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import PartyForm from "../../ui/PartyForm.vue";

const props = defineProps({ people: String, party: Object, ledger: Array, more: Number, accounts: Array, today: String, shop: Object });
const customer = computed(() => props.people === "customers");
const url = computed(() => `/seller/${props.people}/${props.party.id}`);
const editing = ref(false);
const form = useForm({ amount: "", back: false, waive: "", account: "cash", date: props.today, note: "" });
const pay = () => form.transform((d) => ({ ...d, waive: d.back ? "" : d.waive })).post(`${url.value}/pay`, { preserveScroll: true, onSuccess: () => form.reset("amount", "waive", "note", "back") });
const remove = () => confirm(t("Delete “:name”?", { name: props.party.name })) && router.delete(url.value, { onError: complain });
const undo = (row) => confirm(t("Delete this payment?")) && router.delete(`/seller/cash/${row.entry}`, { preserveScroll: true, onError: complain });
const print = () => window.print();
</script>

<template>
    <p class="mb-4 hidden print:block"><b class="text-xl">{{ shop.shop_name }}</b><br />{{ shop.full_address }}<br />{{ shop.phone }}</p>
    <PageHead :title="party.name">
        <span class="no-print flex flex-wrap gap-2.5"><button class="btn-line" @click="print"><Printer :size="17" />{{ t("Print") }}</button><button class="btn-line" @click="editing = true"><Pencil :size="17" />{{ t("Edit") }}</button><Link :href="`/seller/${customer ? 'sales' : 'purchases'}/new?party=${party.id}`" class="btn"><Plus :size="18" />{{ customer ? t("New sale") : t("New purchase") }}</Link></span>
    </PageHead>
    <div class="mb-6 grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
        <section class="card p-5">
            <p class="text-mute">{{ party.balance < 0 ? t("Paid in advance") : customer ? t("Owes you") : t("You owe") }}</p>
            <p class="num font-sign text-5xl font-bold" :class="party.balance > 0 ? 'text-rani' : 'text-leaf'">{{ money(Math.abs(party.balance)) }}</p>
            <p class="mt-3"><a v-if="party.phone" :href="`tel:${party.phone}`" class="link num">{{ party.phone }}</a><a v-if="party.email" :href="`mailto:${party.email}`" class="link ml-3">{{ party.email }}</a></p>
            <p v-if="party.address">{{ party.address }}</p><p v-if="party.note" class="mt-2 text-mute">{{ party.note }}</p>
            <button v-if="!ledger.length" class="btn-bad btn-sm no-print mt-4" @click="remove"><Trash2 :size="16" />{{ t("Delete") }}</button>
        </section>
        <form class="card no-print grid gap-3 p-5" @submit.prevent="pay">
            <div class="flex gap-2"><button type="button" class="chip" :class="{ 'chip-on': !form.back }" @click="form.back = false">{{ customer ? t("Collect a due") : t("Pay the supplier") }}</button><button type="button" class="chip" :class="{ 'chip-on': form.back }" @click="form.back = true">{{ customer ? t("Pay back") : t("Get money back") }}</button></div>
            <div class="grid grid-cols-2 gap-3">
                <Field v-model="form.amount" :label="t('Amount')" type="number" min="0" suffix="৳" :placeholder="!form.back && party.balance > 0 ? String(party.balance) : ''" :error="form.errors.amount" />
                <Field v-model="form.account" :label="t('Account')" type="select" :options="accountList(accounts)" :error="form.errors.account" />
                <Field v-model="form.date" :label="t('Date')" type="date" required :max="today" :error="form.errors.date" />
                <Field v-if="customer && !form.back" v-model="form.waive" :label="t('Let go of')" type="number" min="0" suffix="৳" :error="form.errors.waive" />
            </div>
            <Field v-model="form.note" :label="t('Note')" :error="form.errors.note" />
            <button class="btn justify-self-start" :disabled="form.processing">{{ t("Save payment") }}</button>
        </form>
    </div>
    <h2 class="mb-2 text-xl">{{ t("Everything between you") }}</h2>
    <div class="table-box"><table><thead><tr><th>{{ t("Date") }}</th><th>{{ t("What") }}</th><th class="text-right">{{ t("Amount") }}</th><th class="text-right">{{ t("Due after") }}</th><th class="no-print"><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead><tbody>
        <tr v-for="(r, i) in ledger" :key="i">
            <td class="num whitespace-nowrap">{{ date(r.date) }}</td>
            <td class="min-w-40">{{ billName(r.kind) }}<template v-if="r.account">, {{ accountName(r.account) }}</template> <Link v-if="r.bill" :href="billUrl(r.ref.startsWith('P') ? 'purchase' : 'sale', r.bill)" class="link num">{{ r.ref }}</Link><span v-if="r.note" class="block text-mute">{{ r.note }}</span></td>
            <td class="num text-right font-bold" :class="r.change > 0 ? 'text-rani' : 'text-leaf'">{{ r.change > 0 ? "+" : "" }}{{ money(r.change) }}</td>
            <td class="num text-right">{{ money(r.due) }}</td>
            <td class="no-print w-12 p-0!"><button v-if="r.entry" class="icon-btn text-rani" :aria-label="t('Delete this payment')" @click="undo(r)"><Trash2 :size="16" /></button></td>
        </tr>
        <tr v-if="party.opening && !more"><td></td><td>{{ t("Due from before") }}</td><td></td><td class="num text-right">{{ money(party.opening) }}</td><td class="no-print"></td></tr>
        <tr v-if="!ledger.length && !party.opening"><td colspan="5" class="text-mute">{{ t("Nothing yet.") }}</td></tr>
    </tbody></table></div>
    <p v-if="more" class="mt-3 text-mute">{{ t("There are :n older lines.", { n: more }) }}</p>
    <Modal v-model="editing" :title="t('Edit')"><PartyForm :people="people" :party="party" @done="editing = false" /></Modal>
</template>
