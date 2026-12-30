<script setup>
import { computed, ref } from "vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { ArrowLeftRight, Plus, Trash2 } from "@lucide/vue";
import { accountList, accountName, billUrl } from "../../lib/books";
import { clean, date, money } from "../../lib/format";
import { t } from "../../lib/i18n";
import { complain } from "../../lib/toast";
import DateRange from "../../ui/DateRange.vue";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";

const props = defineProps({ balances: Object, entries: Object, in: Number, out: Number, accounts: Array, categories: Array, today: String, filters: Object });
const total = computed(() => Object.values(props.balances).reduce((a, b) => a + b, 0));
const kinds = [["expense", t("Expense")], ["income", t("Other income")], ["owner_in", t("Owner put in")], ["owner_out", t("Owner took out")], ["opening", t("Money at the start")], ["platform", t("Paid to the platform")]];
const hints = { income: t("Money earned outside sales, such as rent for a corner of the shop."), owner_in: t("Your own money put into the shop. It is not income."), owner_out: t("Money you took for yourself. It is not an expense."), opening: t("What was already there when you started using these accounts."), platform: t("Commission you owed in your wallet and paid by hand. It was already taken off your profit.") };

const open = ref(false);
const form = useForm({ kind: "expense", category: "", amount: "", account: "cash", to: "", date: props.today, note: "" });
function start(kind) {
    form.reset();
    form.clearErrors();
    Object.assign(form, { kind, date: props.today });
    open.value = true;
}
const save = () => form.transform((d) => ({ ...d, category: d.kind === "expense" ? d.category : null, to: d.kind === "transfer" ? d.to : null })).post("/seller/cash", { preserveScroll: true, onSuccess: () => (open.value = false) });
const remove = (e) => confirm(t("Delete this line?")) && router.delete(`/seller/cash/${e.id}`, { preserveScroll: true, onError: complain });
const only = (change) => router.get("/seller/cash", clean({ ...props.filters, ...change }), { preserveScroll: true });
</script>

<template>
    <PageHead :title="t('Cash and expenses')"><button class="btn-line" @click="start('transfer')"><ArrowLeftRight :size="17" />{{ t("Move money") }}</button><button class="btn" @click="start('expense')"><Plus :size="18" />{{ t("Add expense or cash") }}</button></PageHead>
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <button v-for="[key, name, value] in [['', t('All together'), total], ...accounts.map((a) => [a, accountName(a), balances[a]])]" :key="key" class="card p-3.5 text-left hover:border-leaf" :class="{ 'border-leaf bg-leaf-soft': (filters.account ?? '') === key }" @click="only({ account: key })"><span class="text-mute">{{ name }}</span><b class="num mt-0.5 block font-sign text-xl" :class="{ 'text-rani': value < 0 }">{{ money(value) }}</b></button>
    </div>
    <DateRange :key="JSON.stringify(filters)" :filters="filters" class="mb-4" />
    <div class="mb-3 flex flex-wrap items-center gap-x-5 gap-y-2"><span class="flex gap-1.5"><button class="chip" :class="{ 'chip-on': !filters.kind }" @click="only({ kind: '' })">{{ t("Everything") }}</button><button class="chip" :class="{ 'chip-on': filters.kind }" @click="only({ kind: 'expense' })">{{ t("Expenses") }}</button></span><span class="num">{{ t("In") }} <b class="text-leaf">{{ money(props.in) }}</b></span><span class="num">{{ t("Out") }} <b class="text-rani">{{ money(out) }}</b></span></div>
    <div class="table-box"><table><thead><tr><th>{{ t("Date") }}</th><th>{{ t("What") }}</th><th>{{ t("Account") }}</th><th class="text-right">{{ t("Amount") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead><tbody>
        <tr v-for="e in entries.data" :key="e.id">
            <td class="num whitespace-nowrap">{{ date(e.date) }}</td>
            <td class="min-w-44">{{ t(e.what) }} <Link v-if="e.ref" :href="e.bill_id ? billUrl(e.kind, e.bill_id) : `/seller/orders/${e.order_id}`" class="link num">{{ e.ref }}</Link><Link v-if="e.party" :href="`/seller/${e.party.type}s/${e.party.id}`" class="block text-mute hover:text-leaf">{{ e.party.name }}</Link><span v-if="e.note" class="block text-mute">{{ e.note }}</span></td>
            <td class="whitespace-nowrap">{{ accountName(e.account) }}</td>
            <td class="num text-right font-bold" :class="e.amount < 0 ? 'text-rani' : 'text-leaf'">{{ e.amount > 0 ? "+" : "" }}{{ money(e.amount) }}</td>
            <td class="w-12 p-0!"><button v-if="e.manual" class="icon-btn text-rani" :aria-label="t('Delete this line')" @click="remove(e)"><Trash2 :size="16" /></button></td>
        </tr>
        <tr v-if="!entries.data.length"><td colspan="5" class="text-mute">{{ t("Nothing here yet. Start with the money you have now: Add expense or cash, then Money at the start.") }}</td></tr>
    </tbody></table></div>
    <Pager :data="entries" />

    <Modal v-model="open" :title="form.kind === 'transfer' ? t('Move money') : t('Add expense or cash')">
        <form class="grid gap-4" @submit.prevent="save">
            <Field v-if="form.kind !== 'transfer'" v-model="form.kind" :label="t('What is it?')" type="select" :options="kinds" :hint="hints[form.kind]" :error="form.errors.kind" />
            <Field v-if="form.kind === 'expense'" v-model="form.category" :label="t('What for')" type="select" required :options="categories.map((c) => [c, t(c)])" :error="form.errors.category"><option value="" disabled>{{ t("Choose") }}</option></Field>
            <Field v-model="form.amount" :label="t('Amount')" type="number" min="0" required suffix="৳" :error="form.errors.amount" />
            <Field v-model="form.account" :label="form.kind === 'transfer' ? t('From') : t('Account')" type="select" :options="accountList(accounts)" :error="form.errors.account" />
            <Field v-if="form.kind === 'transfer'" v-model="form.to" :label="t('To')" type="select" required :options="accountList(accounts.filter((a) => a !== form.account))" :error="form.errors.to"><option value="" disabled>{{ t("Choose") }}</option></Field>
            <Field v-model="form.date" :label="t('Date')" type="date" required :max="today" :error="form.errors.date" />
            <Field v-model="form.note" :label="t('Note')" :error="form.errors.note" />
            <button class="btn" :disabled="form.processing">{{ t("Save") }}</button>
        </form>
    </Modal>
</template>
