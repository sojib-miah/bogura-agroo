<script setup>
import { useForm } from "@inertiajs/vue3";
import { pct } from "../../lib/format";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import PageHead from "../../ui/PageHead.vue";
import Place from "../../ui/Place.vue";

const props = defineProps({ shop: Object, rate: [Number, String], districts: Object, methods: Object });
const keys = ["shop_name", "description", "phone", "email", "website", "division", "district", "upozilla", "union_name", "city_corporation", "pouroshova", "word_number", "address", "postcode", "nid_number", "trade_license", "tin_number", "bin_number", "payout_method", "payout_account", "payout_name", "meta_title", "meta_description"];
const form = useForm({ ...Object.fromEntries(keys.map((k) => [k, props.shop[k] ?? ""])), logo: null, banner: null });
</script>

<template>
    <PageHead title="Shop settings" />
    <form class="grid gap-5" @submit.prevent="form.post('/seller/settings', { preserveScroll: true, onSuccess: () => form.reset('logo', 'banner') })">
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">How the shop looks</h2>
            <ImageField v-model="form.logo" label="Logo" :current="shop.logo" :error="form.errors.logo" />
            <ImageField v-model="form.banner" label="Cover photo" wide :current="shop.banner" hint="Wide photos work best." :error="form.errors.banner" />
            <Field v-model="form.shop_name" class="sm:col-span-2" label="Shop or company name" required :error="form.errors.shop_name" />
            <Field v-model="form.description" class="sm:col-span-2" label="About the shop" type="textarea" :rows="4" :error="form.errors.description" />
            <Field v-model="form.phone" label="Phone" :error="form.errors.phone" /><Field v-model="form.email" label="Email" type="email" :error="form.errors.email" />
            <Field v-model="form.website" label="Website" type="url" placeholder="https://" :error="form.errors.website" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <h2 class="text-xl sm:col-span-full">Where it is</h2>
            <Place v-model:division="form.division" v-model:district="form.district" :districts="districts" :errors="form.errors" />
            <Field v-for="[k, l] in [['upozilla', 'Upazila or thana'], ['union_name', 'Union'], ['pouroshova', 'Pouroshova'], ['city_corporation', 'City corporation'], ['word_number', 'Ward number'], ['postcode', 'Postcode']]" :key="k" v-model="form[k]" :label="l" :error="form.errors[k]" />
            <Field v-model="form.address" class="sm:col-span-full" label="House, road and area" :error="form.errors.address" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-3">
            <div class="sm:col-span-3"><h2 class="text-xl">Where your money goes</h2><p class="text-mute">Your commission is {{ pct(rate) }}. Some categories may have their own rate.</p></div>
            <Field v-model="form.payout_method" label="Send it to" type="select" :options="Object.entries(methods)" :error="form.errors.payout_method"><option value="">Choose</option></Field>
            <Field v-model="form.payout_account" :label="form.payout_method === 'bank' ? 'Bank, branch and account number' : 'Account number'" :error="form.errors.payout_account" /><Field v-model="form.payout_name" label="Name on the account" :error="form.errors.payout_name" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-xl">Papers</h2><p class="text-mute">Only admins see these. The BIN is also printed on your invoices.</p></div>
            <Field v-for="[k, l] in [['nid_number', 'National ID number'], ['trade_license', 'Trade licence'], ['tin_number', 'TIN'], ['bin_number', 'BIN']]" :key="k" v-model="form[k]" :label="l" :error="form.errors[k]" />
        </section>
        <details class="card p-5"><summary class="font-sign text-xl font-bold">Search engines</summary><div class="mt-4 grid gap-4"><Field v-model="form.meta_title" label="Page title" :error="form.errors.meta_title" /><Field v-model="form.meta_description" label="Page description" type="textarea" :error="form.errors.meta_description" /></div></details>
        <button class="btn justify-self-start" :disabled="form.processing">Save shop</button>
    </form>
</template>
