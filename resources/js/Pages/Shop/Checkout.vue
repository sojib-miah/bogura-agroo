<script setup>
import { computed, watch } from "vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { money, shade } from "../../lib/format";
import CouponBox from "../../ui/CouponBox.vue";
import Field from "../../ui/Field.vue";
import Place from "../../ui/Place.vue";
import Totals from "../../ui/Totals.vue";

const props = defineProps({ cart: Object, addresses: Array, district: String, districts: Object, methods: Object });
const saved = props.addresses[0];
const form = useForm({
    name: saved?.name ?? usePage().props.auth.user.name, phone: saved?.phone ?? "", division: saved?.division ?? "", district: saved?.district ?? "", upozilla: saved?.upozilla ?? "", address: saved?.address ?? "",
    note: "", payment_method: Object.keys(props.methods)[0], payment_sender: "", payment_trx: "",
});
const use = (a) => Object.assign(form, { name: a.name, phone: a.phone, division: a.division, district: a.district, upozilla: a.upozilla ?? "", address: a.address });
const method = computed(() => props.methods[form.payment_method]);

// The delivery fee depends on the district, so ask the server for a fresh total
watch(() => form.district, (district) => district && router.reload({ data: { district }, only: ["cart", "district"], preserveUrl: true }));
const place = () => form.transform((d) => ({ ...d, expected_total: props.cart.total })).post("/checkout", { preserveScroll: (page) => Object.keys(page.props.errors).length > 0 });
</script>

<template>
    <Head :title="t('Checkout')" />
    <form class="wrap grid items-start gap-6 pt-6 lg:grid-cols-[1fr_360px]" @submit.prevent="place">
        <div class="grid gap-5">
            <h1 class="text-3xl">{{ t("Checkout") }}</h1>
            <section class="card p-5">
                <h2 class="mb-4 text-xl">{{ t("Where should it go?") }}</h2>
                <div v-if="addresses.length > 1" class="mb-4 flex flex-wrap gap-2">
                    <button v-for="a in addresses" :key="a.id" type="button" class="chip" :class="{ 'chip-on': form.address === a.address && form.district === a.district }" @click="use(a)">{{ a.address.slice(0, 28) }}, {{ t(a.district) }}</button>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-model="form.name" :label="t('Name')" required autocomplete="name" :error="form.errors.name" />
                    <Field v-model="form.phone" :label="t('Mobile number')" type="tel" required autocomplete="tel" placeholder="01712345678" :error="form.errors.phone" />
                    <Place v-model:division="form.division" v-model:district="form.district" :districts="districts" :errors="form.errors" />
                    <Field v-model="form.upozilla" :label="t('Upazila or thana')" :error="form.errors.upozilla" />
                    <Field v-model="form.address" :label="t('House, road and area')" required autocomplete="street-address" :error="form.errors.address" />
                    <Field v-model="form.note" class="sm:col-span-2" :label="t('Note for the shops')" type="textarea" :rows="2" :error="form.errors.note" />
                </div>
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
