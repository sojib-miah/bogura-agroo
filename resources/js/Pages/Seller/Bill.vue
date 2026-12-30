<script setup>
import { computed, ref } from "vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { Plus, Printer, Undo2 } from "@lucide/vue";
import { accountList, accountName, billName, cents } from "../../lib/books";
import { date, money } from "../../lib/format";
import { t } from "../../lib/i18n";
import { toast } from "../../lib/toast";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Status from "../../ui/Status.vue";
import Totals from "../../ui/Totals.vue";

const props = defineProps({ kind: String, bill: Object, returned: Object, balance: Number, accounts: Array, today: String });
const sale = computed(() => props.kind === "sales");
const main = computed(() => ["sale", "purchase"].includes(props.bill.type));
const left = (i) => Math.round((i.quantity - (props.returned[i.id] ?? 0)) * 1000) / 1000;
const canReturn = computed(() => main.value && !props.bill.cancelled_at && props.bill.items.some((i) => left(i) > 0));
const profit = computed(() => (props.bill.type === "sale" && props.bill.items.every((i) => i.cost !== null) ? cents(props.bill.total - props.bill.items.reduce((all, i) => all + i.quantity * i.cost, 0)) : null));

const open = ref(false);
const form = useForm({ items: {}, refund: "", account: "cash", date: props.today, note: "" });
function start() {
    Object.assign(form, { items: Object.fromEntries(props.bill.items.map((i) => [i.id, 0])), refund: "", account: props.bill.entries[0]?.account ?? "cash", date: props.today, note: "" });
    form.clearErrors();
    open.value = true;
}
// The same sum as on the server: goods come back at the price that was paid after the discount
const worth = computed(() => {
    const goods = props.bill.subtotal - props.bill.discount;
    const rest = cents(goods - props.bill.returns.reduce((all, r) => all + r.total, 0));
    if (props.bill.items.every((i) => Number(form.items[i.id] || 0) >= left(i))) return rest;
    const gross = props.bill.items.reduce((all, i) => all + cents(i.price * (form.items[i.id] || 0)), 0);
    return Math.min(rest, cents(props.bill.subtotal ? (gross * goods) / props.bill.subtotal : 0));
});
const back = computed(() => (form.refund === "" ? (props.bill.party_id ? 0 : worth.value) : form.refund));
const send = () => form.transform((d) => ({ ...d, refund: back.value })).post(`/seller/${props.kind}/${props.bill.id}/return`, { onSuccess: () => (open.value = false) });
const cancel = () => confirm(t("Cancel this bill? Its stock and payment are put back.")) && router.post(`/seller/${props.kind}/${props.bill.id}/cancel`, {}, { preserveScroll: true, onError: (e) => toast(Object.values(e)[0], true) });
</script>

<template>
    <PageHead :title="`${billName(bill.type)} ${bill.ref}`">
        <a v-if="bill.type !== 'waiver'" :href="`/seller/${kind}/${bill.id}/print`" target="_blank" class="btn-line"><Printer :size="17" />{{ t("Print") }}</a>
        <button v-if="canReturn" class="btn-line" @click="start"><Undo2 :size="17" />{{ t("Return") }}</button>
        <Link :href="`/seller/${kind}/new`" class="btn"><Plus :size="18" />{{ sale ? t("New sale") : t("New purchase") }}</Link>
    </PageHead>
    <p class="num -mt-2 mb-4 flex flex-wrap items-center gap-2 text-mute">{{ date(bill.date) }}<Status v-if="bill.cancelled_at" value="cancelled" /><template v-if="bill.parent">· {{ t("From bill") }} <Link :href="`/seller/${kind}/${bill.parent.id}`" class="link">{{ bill.parent.ref }}</Link></template></p>
    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="grid grid-cols-1 gap-5">
            <div v-if="bill.items.length" class="table-box"><table><thead><tr><th>{{ t("Item") }}</th><th class="text-right">{{ t("Price") }}</th><th class="text-right">{{ t("Qty") }}</th><th class="text-right">{{ t("Total") }}</th></tr></thead><tbody>
                <tr v-for="i in bill.items" :key="i.id"><td class="min-w-40"><b>{{ i.name }}</b><span v-if="i.variant_name" class="text-mute">, {{ i.variant_name }}</span><span v-if="returned[i.id]" class="block text-rani">{{ t(":n returned", { n: Number(returned[i.id]) }) }}</span></td><td class="num text-right">{{ money(i.price) }}</td><td class="num text-right">{{ num(i.quantity) }} {{ i.unit ? t(i.unit) : "" }}</td><td class="num text-right font-bold">{{ money(i.total) }}</td></tr>
            </tbody></table></div>
            <p v-if="bill.note" class="card p-4">{{ bill.note }}</p>
            <section v-if="bill.returns.length" class="card p-5"><h2 class="mb-1 text-lg">{{ t("Returns") }}</h2><Link v-for="r in bill.returns" :key="r.id" :href="`/seller/${kind}/${r.id}`" class="num flex justify-between gap-3 border-b border-line py-2.5 last:border-0 hover:text-leaf"><span>{{ r.ref }}, {{ date(r.date) }}</span><b>{{ money(r.total) }}</b></Link></section>
            <button v-if="!bill.cancelled_at" class="btn-bad btn-sm justify-self-start" @click="cancel">{{ t("Cancel this bill") }}</button>
        </div>
        <aside class="grid gap-5">
            <section class="card grid gap-3 p-5">
                <Totals :rows="[[t('Items'), bill.subtotal], [t('Discount'), -bill.discount], [t('Delivery, other'), bill.extra]]" :total="bill.total" />
                <p v-for="e in bill.entries" :key="e.id" class="num flex justify-between gap-3"><span class="text-mute">{{ e.amount > 0 ? t("Money received") : t("Money paid") }}, {{ accountName(e.account) }}</span><b>{{ money(Math.abs(e.amount)) }}</b></p>
                <p v-if="profit !== null && !bill.cancelled_at" class="num flex justify-between gap-3 border-t border-line pt-3"><span class="text-mute">{{ t("Your profit") }}</span><b :class="profit < 0 ? 'text-rani' : 'text-leaf'">{{ money(profit) }}</b></p>
            </section>
            <section v-if="bill.party" class="card p-5"><h2 class="mb-1 text-lg">{{ sale ? t("Customer") : t("Supplier") }}</h2><Link :href="`/seller/${sale ? 'customers' : 'suppliers'}/${bill.party.id}`" class="link">{{ bill.party.name }}</Link><p class="num">{{ bill.party.phone }}</p><p v-if="balance" class="num mt-2">{{ balance > 0 ? t("Due now:") : t("Paid in advance:") }} <b :class="{ 'text-rani': balance > 0 }">{{ money(Math.abs(balance)) }}</b></p></section>
        </aside>
    </div>

    <Modal v-model="open" :title="t('Return')">
        <form class="grid gap-4" @submit.prevent="send">
            <p v-if="form.errors.items" class="font-medium text-rani" role="alert">{{ form.errors.items }}</p>
            <label v-for="i in bill.items.filter((x) => left(x) > 0)" :key="i.id" class="flex items-center gap-3"><span class="min-w-0 flex-1"><b>{{ i.name }}</b><span v-if="i.variant_name">, {{ i.variant_name }}</span><span class="block text-sm text-mute">{{ t("Up to :n", { n: left(i) }) }}</span></span><input v-model="form.items[i.id]" type="number" min="0" :max="left(i)" :step="i.product_id ? 1 : 'any'" class="input num w-24! text-center" /></label>
            <p class="num rounded-xl bg-leaf-soft p-3">{{ t("Worth, after the discount:") }} <b>{{ money(worth) }}</b></p>
            <div class="grid grid-cols-2 gap-3">
                <Field v-model="form.refund" :label="sale ? t('Paid back now') : t('Received back now')" type="number" min="0" suffix="৳" :placeholder="String(back)" :error="form.errors.refund" />
                <Field v-model="form.account" :label="t('Account')" type="select" :options="accountList(accounts)" :error="form.errors.account" />
            </div>
            <p v-if="bill.party_id" class="text-sm text-mute">{{ t("Whatever is not paid back is taken off the due.") }}</p>
            <Field v-model="form.date" :label="t('Date')" type="date" required :max="today" :error="form.errors.date" />
            <Field v-model="form.note" :label="t('Note')" :error="form.errors.note" />
            <button class="btn" :disabled="form.processing">{{ t("Save return") }}</button>
        </form>
    </Modal>
</template>
