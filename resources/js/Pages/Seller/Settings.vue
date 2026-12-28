<script setup>
import { useForm } from "@inertiajs/vue3";
import { payName, pct } from "../../lib/format";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import PageHead from "../../ui/PageHead.vue";
import AreaPicker from "../../ui/AreaPicker.vue";

const props = defineProps({ shop: Object, rate: [Number, String], districts: Object, methods: Object });
const keys = ["shop_name", "description", "phone", "email", "website", "division", "district", "upozilla", "union_name", "city_corporation", "pouroshova", "word_number", "address", "postcode", "nid_number", "trade_license", "tin_number", "bin_number", "payout_method", "payout_account", "payout_name", "meta_title", "meta_description"];
const form = useForm({ ...Object.fromEntries(keys.map((k) => [k, props.shop[k] ?? ""])), logo: null, banner: null });
</script>

<template>
    <PageHead :title="t('Shop settings')" />
    <form class="grid gap-5" @submit.prevent="form.post('/seller/settings', { preserveScroll: true, onSuccess: () => form.reset('logo', 'banner') })">
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">{{ t("How the shop looks") }}</h2>
            <ImageField v-model="form.logo" :label="t('Logo')" :current="shop.logo" :error="form.errors.logo" />
            <ImageField v-model="form.banner" :label="t('Cover photo')" wide :current="shop.banner" :hint="t('Wide photos work best.')" :error="form.errors.banner" />
            <Field v-model="form.shop_name" class="sm:col-span-2" :label="t('Shop or company name')" required :error="form.errors.shop_name" />
            <Field v-model="form.description" class="sm:col-span-2" :label="t('About the shop')" type="textarea" :rows="4" :error="form.errors.description" />
            <Field v-model="form.phone" :label="t('Phone')" :error="form.errors.phone" /><Field v-model="form.email" :label="t('Email')" type="email" :error="form.errors.email" />
            <Field v-model="form.website" :label="t('Website')" type="url" placeholder="https://" :error="form.errors.website" />
        </section>
        <section class="card grid gap-4 p-5 ">
            <h2 class="text-xl">{{ t("Where it is") }}</h2>
            <AreaPicker :form="form" :districts="districts" />
            <Field v-model="form.postcode" class="max-w-xs" :label="t('Postcode')" :error="form.errors.postcode" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-3">
            <div class="sm:col-span-3"><h2 class="text-xl">{{ t("Where your money goes") }}</h2><p class="text-mute">{{ t("Your commission is :rate. Some categories may have their own rate.", { rate: pct(rate) }) }}</p></div>
            <Field v-model="form.payout_method" :label="t('Send it to')" type="select" :options="Object.keys(methods).map((m) => [m, payName(m)])" :error="form.errors.payout_method"><option value="">{{ t("Choose") }}</option></Field>
            <Field v-model="form.payout_account" :label="form.payout_method === 'bank' ? t('Bank, branch and account number') : t('Account number')" :error="form.errors.payout_account" /><Field v-model="form.payout_name" :label="t('Name on the account')" :error="form.errors.payout_name" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-xl">{{ t("Papers") }}</h2><p class="text-mute">{{ t("Only admins see these. The BIN is also printed on your invoices.") }}</p></div>
            <Field v-for="[k, l] in [['nid_number', t('National ID number')], ['trade_license', t('Trade licence')], ['tin_number', t('TIN')], ['bin_number', t('BIN')]]" :key="k" v-model="form[k]" :label="l" :error="form.errors[k]" />
        </section>
        <details class="card p-5"><summary class="font-sign text-xl font-bold">{{ t("Search engines") }}</summary><div class="mt-4 grid gap-4"><Field v-model="form.meta_title" :label="t('Page title')" :error="form.errors.meta_title" /><Field v-model="form.meta_description" :label="t('Page description')" type="textarea" :error="form.errors.meta_description" /></div></details>
        <button class="btn justify-self-start" :disabled="form.processing">{{ t("Save shop") }}</button>
    </form>
</template>
