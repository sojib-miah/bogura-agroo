<script setup>
import { computed, ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import { Minus, Plus, Trash2, UserPlus, X } from "@lucide/vue";
import { accountList, cents } from "../../lib/books";
import { money } from "../../lib/format";
import { t } from "../../lib/i18n";
import Field from "../../ui/Field.vue";
import Finder from "../../ui/Finder.vue";
import PageHead from "../../ui/PageHead.vue";
import Totals from "../../ui/Totals.vue";

const props = defineProps({ kind: String, accounts: Array, today: String, party: Object });
const sale = props.kind === "sales";
const form = useForm({ items: [], party_id: null, new_party: { name: "", phone: "" }, date: props.today, discount: "", extra: "", paid: "", account: "cash", note: "" });
const party = ref(props.party);
const adding = ref(false); // writing down someone new
let key = 0;

function add(p) {
    form.clearErrors();
    const same = form.items.find((i) => i.product_id === p.product_id && i.variant_id === p.variant_id);
    if (same) same.quantity = Number(same.quantity) + 1;
    else form.items.push({ ...p, key: ++key, quantity: 1, price: (sale ? p.price : p.cost) ?? "" });
}
const addOther = () => form.items.push({ key: ++key, product_id: null, variant_id: null, name: "", quantity: 1, price: "", cost: "" });
function drop(i) {
    form.items.splice(i, 1);
    form.clearErrors(); // the messages go by line number
}
const step = (i, n) => (i.quantity = Math.max(1, (Number(i.quantity) || 0) + n));

const subtotal = computed(() => cents(form.items.reduce((all, i) => all + cents(i.quantity * i.price), 0)));
const total = computed(() => cents(subtotal.value - Number(form.discount || 0) + Number(form.extra || 0)));
// Until something is typed the bill counts as paid in full
const given = computed(() => (form.paid === "" ? total.value : cents(form.paid)));
const change = computed(() => cents(given.value - total.value));
const named = computed(() => party.value || (adding.value && form.new_party.name.trim()));

const save = () => form.transform((d) => ({
    ...d, party_id: party.value?.id ?? null, new_party: !party.value && adding.value ? d.new_party : null,
    paid: Math.max(0, Math.min(given.value, total.value)),
    items: d.items.map(({ product_id, variant_id, name, quantity, price, cost }) => ({ product_id, variant_id, name, quantity, price, cost: product_id || cost === "" ? null : cost })),
})).post(`/seller/${props.kind}`, { preserveScroll: true });
</script>

<template>
    <PageHead :title="sale ? t('New sale') : t('New purchase')" />
    <form class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px]" @submit.prevent="save">
        <section class="card p-4 sm:p-5">
            <div class="flex flex-wrap gap-2.5">
                <Finder url="/seller/items" class="min-w-56 flex-1" :placeholder="t('Product name, SKU or barcode')" @pick="add">
                    <template #default="{ row }">
                        <span class="min-w-0 flex-1"><b class="block truncate">{{ row.name }}</b><span class="text-sm text-mute"><template v-if="row.variant_name">{{ row.variant_name }} · </template>{{ row.stock === null ? t("Not counted") : t(":n in stock", { n: row.stock }) }}</span></span>
                        <b class="num">{{ sale ? money(row.price) : row.cost === null ? "" : money(row.cost) }}</b>
                    </template>
                </Finder>
                <button type="button" class="btn-line" @click="addOther"><Plus :size="17" />{{ t("Something else") }}</button>
            </div>
            <p v-if="form.errors.items" class="mt-3 font-medium text-rani" role="alert">{{ form.errors.items }}</p>
            <p v-if="!form.items.length" class="py-12 text-center text-mute">{{ sale ? t("Search for a product or scan its barcode. Use “Something else” for work or goods that are not in your list.") : t("Search for the products you bought. Use “Something else” for things you use up yourself, like shopping bags.") }}</p>
            <ul class="mt-2 divide-y divide-line">
                <li v-for="(i, n) in form.items" :key="i.key" class="grid gap-2 py-3.5">
                    <div class="flex items-center gap-2">
                        <p v-if="i.product_id" class="min-w-0 flex-1"><b>{{ i.name }}</b><span v-if="i.variant_name" class="text-mute">, {{ i.variant_name }}</span><span v-if="i.stock !== null" class="block text-sm" :class="sale && i.quantity > i.stock && !i.backorders ? 'font-medium text-rani' : 'text-mute'">{{ t(":n in stock", { n: i.stock }) }}</span></p>
                        <Field v-else v-model="i.name" class="flex-1" :placeholder="t('What is it?')" :aria-label="t('What is it?')" required :error="form.errors[`items.${n}.name`]" />
                        <button type="button" class="icon-btn text-rani" :aria-label="t('Remove this line')" @click="drop(n)"><Trash2 :size="17" /></button>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <span class="flex items-center">
                            <button type="button" class="icon-btn" :aria-label="t('One less')" @click="step(i, -1)"><Minus :size="16" /></button>
                            <input v-model="i.quantity" type="number" :step="i.product_id ? 1 : 'any'" min="0" required class="input num w-20! text-center" :aria-label="t('Quantity')" />
                            <button type="button" class="icon-btn" :aria-label="t('One more')" @click="step(i, 1)"><Plus :size="16" /></button>
                        </span>
                        <span class="text-mute">×</span>
                        <input v-model="i.price" type="number" step="any" min="0" required class="input num w-30!" :placeholder="t('Price')" :aria-label="sale ? t('Price') : t('Price paid for one')" />
                        <input v-if="sale && !i.product_id" v-model="i.cost" type="number" step="any" min="0" class="input num w-32!" :placeholder="t('Your cost')" :aria-label="t('Your cost')" />
                        <b class="num ml-auto">{{ money(i.quantity * i.price) }}</b>
                    </div>
                    <p v-if="form.errors[`items.${n}.quantity`] || form.errors[`items.${n}.price`]" class="text-sm font-medium text-rani" role="alert">{{ form.errors[`items.${n}.quantity`] || form.errors[`items.${n}.price`] }}</p>
                </li>
            </ul>
        </section>

        <aside class="card grid gap-4 p-5 lg:sticky lg:top-20">
            <div>
                <h2 class="mb-2 text-lg">{{ sale ? t("Customer") : t("Supplier") }}</h2>
                <div v-if="party" class="flex items-center gap-2 rounded-xl bg-leaf-soft py-1.5 pr-1 pl-3.5"><p class="min-w-0 flex-1"><b class="block truncate">{{ party.name }}</b><span class="num text-sm">{{ party.phone }}<template v-if="party.balance"> · {{ t("Due :amount", { amount: money(party.balance) }) }}</template></span></p><button type="button" class="icon-btn" :aria-label="t('Remove')" @click="party = null"><X :size="17" /></button></div>
                <div v-else-if="adding" class="grid gap-2.5">
                    <Field v-model="form.new_party.name" :placeholder="t('Name')" :aria-label="t('Name')" :error="form.errors['new_party.name']" />
                    <Field v-model="form.new_party.phone" type="tel" :placeholder="t('Mobile number')" :aria-label="t('Mobile number')" :error="form.errors['new_party.phone']" />
                    <button type="button" class="link justify-self-start text-sm" @click="adding = false">{{ t("Choose from the list") }}</button>
                </div>
                <div v-else class="grid gap-2">
                    <Finder :url="`/seller/people?type=${sale ? 'customer' : 'supplier'}`" :placeholder="t('Name or phone number')" @pick="party = $event">
                        <template #default="{ row }"><span class="min-w-0 flex-1"><b class="block truncate">{{ row.name }}</b><span class="num text-sm text-mute">{{ row.phone }}</span></span><b v-if="row.balance" class="num" :class="{ 'text-rani': row.balance > 0 }">{{ money(row.balance) }}</b></template>
                    </Finder>
                    <button type="button" class="link flex items-center gap-1.5 justify-self-start text-sm" @click="adding = true"><UserPlus :size="16" />{{ sale ? t("New customer") : t("New supplier") }}</button>
                </div>
                <p v-if="form.errors.party_id" class="mt-1.5 text-sm font-medium text-rani" role="alert">{{ form.errors.party_id }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <Field v-model="form.discount" :label="t('Discount')" type="number" min="0" suffix="৳" :error="form.errors.discount" />
                <Field v-model="form.extra" :label="t('Delivery, other')" type="number" min="0" suffix="৳" :error="form.errors.extra" />
            </div>
            <Totals :rows="[[t('Items'), subtotal], [t('Discount'), -form.discount], [t('Delivery, other'), form.extra]]" :total="total" />
            <div class="grid grid-cols-2 gap-3">
                <Field v-model="form.paid" :label="sale ? t('Received') : t('Paid')" type="number" min="0" suffix="৳" :placeholder="String(total)" :error="form.errors.paid" />
                <Field v-model="form.account" :label="t('Account')" type="select" :options="accountList(accounts)" :error="form.errors.account" />
            </div>
            <div class="flex flex-wrap gap-2"><button type="button" class="chip" :class="{ 'chip-on': form.paid === '' }" @click="form.paid = ''">{{ t("Paid in full") }}</button><button type="button" class="chip" :class="{ 'chip-on': form.paid !== '' && Number(form.paid) === 0 }" @click="form.paid = 0">{{ t("All on credit") }}</button></div>
            <p v-if="change > 0" class="num rounded-xl bg-sun/20 p-3 text-lg">{{ t("Change to give back:") }} <b>{{ money(change) }}</b></p>
            <p v-else-if="change < 0" class="num rounded-xl bg-rani-soft p-3">{{ t("Left as due:") }} <b>{{ money(-change) }}</b><span v-if="!named" class="block text-sm">{{ sale ? t("Choose a customer to sell on credit.") : t("Choose a supplier to buy on credit.") }}</span></p>
            <Field v-model="form.date" :label="t('Date')" type="date" required :max="today" :error="form.errors.date" />
            <Field v-model="form.note" :label="t('Note')" :error="form.errors.note" />
            <button class="btn" :disabled="form.processing || !form.items.length">{{ sale ? t("Save sale") : t("Save purchase") }}</button>
        </aside>
    </form>
</template>
