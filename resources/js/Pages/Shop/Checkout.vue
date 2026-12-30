<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router, useForm, usePage } from "@inertiajs/vue3";
import { delivery, money, shade } from "../../lib/format";
import AreaPicker from "../../ui/AreaPicker.vue";
import CouponBox from "../../ui/CouponBox.vue";
import Field from "../../ui/Field.vue";
import Totals from "../../ui/Totals.vue";

const props = defineProps({ cart: Object, mine: Object, addresses: Array, phone: String, districts: Object, methods: Object });
const blank = delivery({ name: usePage().props.auth.user.name, phone: props.phone });
const form = useForm({
    ...(props.mine ? delivery(props.mine) : props.addresses[0] ? delivery(props.addresses[0]) : blank), save_address: !props.mine,
    note: "", payment_method: Object.keys(props.methods)[0], payment_sender: "", payment_trx: "",
});

// Two ways to say where it goes: the address on the profile, or another one. What was typed is kept when switching.
const other = ref(!props.mine);
const typed = ref(blank);
const picked = ref(0); // a new number draws the area lists again
function choose(another) {
    if (another === other.value) return;
    if (!another) typed.value = delivery(form);
    Object.assign(form, another ? typed.value : delivery(props.mine), { save_address: false });
    form.clearErrors();
    other.value = another;
}
function use(a) {
    Object.assign(form, delivery(a));
    form.clearErrors();
    picked.value++;
}
const same = (a) => Object.entries(delivery(a)).every(([k, v]) => String(form[k] ?? "") === String(v));
const wrong = computed(() => Object.keys(blank).map((k) => form.errors[k]).find(Boolean));
const method = computed(() => props.methods[form.payment_method]);

// The delivery fee depends on the district, so ask the server for a fresh total
watch(() => form.district, (district) => router.reload({ data: { district }, only: ["cart"], preserveUrl: true }));
const place = () => form.transform((d) => ({ ...d, expected_total: props.cart.total })).post("/checkout", { preserveScroll: (page) => Object.keys(page.props.errors).length > 0 });
</script>

<template>
    <Head :title="t('Checkout')" />
    <form class="wrap grid grid-cols-1 items-start gap-6 pt-6 lg:grid-cols-[minmax(0,1fr)_360px]" @submit.prevent="place">
        <div class="grid grid-cols-1 gap-5">
            <h1 class="text-3xl">{{ t("Checkout") }}</h1>
            <section class="card p-5">
                <h2 class="mb-4 text-xl">{{ t("Where should it go?") }}</h2>
                <div v-if="mine" class="grid gap-2.5" role="radiogroup" :aria-label="t('Where should it go?')">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4" :class="other ? 'border-line' : 'border-leaf bg-leaf-soft'">
                        <input type="radio" name="where" class="mt-1" :checked="!other" @change="choose(false)" />
                        <span class="min-w-0"><b>{{ t("My address") }}</b><span class="block">{{ mine.name }}, <span class="num">{{ mine.phone }}</span></span><span class="block text-mute">{{ mine.full_address }}</span></span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4" :class="other ? 'border-leaf bg-leaf-soft' : 'border-line'">
                        <input type="radio" name="where" class="mt-1" :checked="other" @change="choose(true)" />
                        <span><b>{{ t("Another address") }}</b><span class="block text-mute">{{ t("For a gift, the office or anywhere else.") }}</span></span>
                    </label>
                </div>
                <p v-if="!other" class="mt-3 text-sm"><span v-if="wrong" class="mb-1 block font-medium text-rani" role="alert">{{ wrong }} {{ t("Update your address on the profile page, or choose another address.") }}</span><Link href="/account/profile#address" class="link">{{ t("Change my address") }}</Link></p>
                <div v-else class="grid grid-cols-1 gap-4" :class="{ 'mt-5': mine }">
                    <div v-if="addresses.length" class="flex flex-wrap gap-2">
                        <button v-for="a in addresses" :key="a.id" type="button" class="chip max-w-full" :class="{ 'chip-on': same(a) }" :title="a.full_address" @click="use(a)"><span class="truncate">{{ a.name }}, {{ a.full_address }}</span></button>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Field v-model="form.name" :label="t('Who receives it')" required autocomplete="name" :error="form.errors.name" />
                        <Field v-model="form.phone" :label="t('Mobile number')" type="tel" required autocomplete="tel" placeholder="01712345678" :error="form.errors.phone" />
                    </div>
                    <AreaPicker :key="picked" :form="form" :districts="districts" delivery />
                    <Field v-model="form.save_address" type="checkbox" :label="mine ? t('Make this my address from now on') : t('Save this as my address')" />
                </div>
                <Field v-model="form.note" class="mt-4" :label="t('Note for the shops')" type="textarea" :rows="2" :error="form.errors.note" />
            </section>
            <section class="card p-5">
                <h2 class="mb-4 text-xl">{{ t("How will you pay?") }}</h2>
                <div class="grid gap-2.5 sm:grid-cols-2">
                    <label v-for="(m, key) in methods" :key="key" class="flex min-h-13 cursor-pointer items-center gap-3 rounded-xl border-2 px-4 font-semibold" :class="form.payment_method === key ? 'border-leaf bg-leaf-soft' : 'border-line'"><input v-model="form.payment_method" type="radio" name="pay" :value="key" />{{ t(m.label) }}</label>
                </div>
                <p v-if="form.errors.payment_method" class="mt-2 text-sm font-medium text-rani" role="alert">{{ form.errors.payment_method }}</p>
                <div v-if="method?.number" class="mt-4 grid gap-4 rounded-xl bg-soft p-4 sm:grid-cols-2">
                    <p class="sm:col-span-2">{{ t("Send :total with :method to this number, then fill in these two. We check it before the shops ship.", { total: money(cart.total), method: t(method.label) }) }} <b class="num select-all">{{ method.number }}</b></p>
                    <Field v-model="form.payment_sender" :label="t('Number you sent from')" required :error="form.errors.payment_sender" />
                    <Field v-model="form.payment_trx" :label="t('Transaction ID')" required :error="form.errors.payment_trx" />
                </div>
            </section>
        </div>
        <aside class="card grid gap-4 p-5 lg:sticky lg:top-36">
            <div v-for="g in cart.groups" :key="g.shop.id" class="border-l-4 pl-3" :style="{ borderColor: shade(g.shop.id) }">
                <b>{{ g.shop.shop_name }}</b>
                <p v-for="l in g.lines" :key="l.key" class="num flex justify-between gap-3 text-sm"><span>{{ num(l.quantity) }} × {{ l.name }}<template v-if="l.variant">, {{ l.variant }}</template></span><span>{{ money(l.total) }}</span></p>
                <p class="num flex justify-between gap-3 text-sm text-mute"><span>{{ t("Delivery") }}</span><span>{{ g.shipping ? money(g.shipping) : t('Free') }}</span></p>
            </div>
            <CouponBox :cart="cart" />
            <Totals :rows="[[t('Items'), cart.subtotal], [t('Discount'), -cart.discount], [t('Delivery'), cart.shipping, true], [t('VAT'), cart.tax]]" :total="cart.total" />
            <p v-if="form.errors.cart" class="font-medium text-rani" role="alert">{{ form.errors.cart }}</p>
            <button class="btn" :disabled="form.processing || !cart.groups.length">{{ t("Place order") }}</button>
        </aside>
    </form>
</template>
