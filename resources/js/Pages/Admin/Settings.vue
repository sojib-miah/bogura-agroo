<script setup>
import { useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import PageHead from "../../ui/PageHead.vue";

const props = defineProps({ settings: Object, ready: Object });
const { logo, favicon, ...values } = props.settings;
const confirm = (text) => window.confirm(text);
const form = useForm({ ...values, logo: null, favicon: null });
</script>

<template>
    <PageHead :title="t('Settings')" />
    <form class="grid gap-5" @submit.prevent="form.post('/admin/settings', { preserveScroll: true, onSuccess: () => form.reset('logo', 'favicon') })">
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-xl">{{ t("Commission and money") }}</h2><p class="text-mute">{{ t("New orders use these. Orders already placed never change.") }}</p></div>
            <Field v-model="form.commission_rate" :label="t('Usual commission')" type="number" required suffix="%" :hint="t('A category or a shop can have its own rate.')" :error="form.errors.commission_rate" />
            <Field v-model="form.min_withdrawal" :label="t('Smallest withdrawal')" type="number" required suffix="৳" :error="form.errors.min_withdrawal" />
            <Field v-model="form.cod_collector" class="sm:col-span-2" :label="t('Who collects cash on delivery?')" type="select" :options="[['platform', t('The platform: you pay each shop its share')], ['seller', t('The shop: it keeps the cash and owes you the commission')]]" :error="form.errors.cod_collector" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-3">
            <h2 class="text-xl sm:col-span-3">{{ t("Ways to pay") }}</h2>
            <Field v-model="form.pay_cod" class="sm:col-span-3" type="checkbox" :label="t('Cash on delivery')" /><p v-if="form.errors.pay_cod" class="text-sm font-medium text-rani sm:col-span-3" role="alert">{{ form.errors.pay_cod }}</p>
            <Field v-for="[k, l] in [['pay_bkash', t('bKash number')], ['pay_nagad', t('Nagad number')], ['pay_rocket', t('Rocket number')]]" :key="k" v-model="form[k]" :label="l" :hint="t('Empty switches it off.')" :error="form.errors[k]" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">{{ t("Delivery and approval") }}</h2>
            <Field v-model="form.shipping_inside" :label="t('Delivery inside the shop’s district')" type="number" required suffix="৳" :error="form.errors.shipping_inside" /><Field v-model="form.shipping_outside" :label="t('Delivery to other districts')" type="number" required suffix="৳" :error="form.errors.shipping_outside" />
            <Field v-model="form.vendor_auto_approve" type="checkbox" :label="t('New shops open right away')" :hint="t('Off: you approve each shop first.')" /><Field v-model="form.product_auto_approve" type="checkbox" :label="t('New products go live right away')" :hint="t('Off: you approve each product first.')" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">{{ t("Name and contact") }}</h2>
            <ImageField v-model="form.logo" :label="t('Logo')" :current="logo" :error="form.errors.logo" /><ImageField v-model="form.favicon" :label="t('Browser tab icon')" :current="favicon" :error="form.errors.favicon" />
            <Field v-model="form.name" :label="t('Site name')" required :error="form.errors.name" /><Field v-model="form.tagline" :label="t('Headline on the home page')" :error="form.errors.tagline" />
            <Field v-model="form.phone" :label="t('Phone')" :error="form.errors.phone" /><Field v-model="form.email" :label="t('Email')" type="email" :error="form.errors.email" />
            <Field v-model="form.whatsapp" :label="t('WhatsApp')" placeholder="8801712345678" :error="form.errors.whatsapp" /><Field v-model="form.facebook" :label="t('Facebook page')" type="url" :error="form.errors.facebook" />
            <Field v-model="form.address" class="sm:col-span-2" :label="t('Address')" :error="form.errors.address" />
            <Field v-model="form.notice" :label="t('Notice above the header')" :placeholder="t('Eid delivery stops on 18 March')" :hint="t('Empty hides it.')" :error="form.errors.notice" /><Field v-model="form.notice_link" :label="t('Notice opens')" placeholder="/products?deals=1" :error="form.errors.notice_link" />
        </section>
        <section class="card grid gap-4 p-5">
            <div><h2 class="text-xl">{{ t("Pages") }}</h2><p class="text-mute">{{ t("While a box is empty, customers see a ready text in their own language. What you write here replaces it and is shown as typed in both languages.") }} {{ t("Start a line with “## ” for a heading or “- ” for a list.") }}</p></div>
            <div v-for="[k, l] in [['page_about', t('About us')], ['page_returns', t('Returns and refunds')], ['page_terms', t('Terms of service')], ['page_privacy', t('Privacy policy')]]" :key="k">
                <Field v-model="form[k]" :label="l" type="textarea" :rows="form[k] ? 12 : 3" :error="form.errors[k]" />
                <p class="mt-2 flex flex-wrap gap-x-5 text-sm"><button v-if="!form[k]" type="button" class="link" @click="form[k] = ready[k]">{{ t("Start from the ready text") }}</button><button v-else type="button" class="link" @click="confirm(t('Clear your text and show the ready one again?')) && (form[k] = '')">{{ t("Go back to the ready text") }}</button><a :href="`/page/${k.slice(5)}`" target="_blank" class="link">{{ t("View page") }}</a></p>
            </div>
        </section>
        <div class="sticky bottom-4"><button class="btn shadow-lg" :disabled="form.processing">{{ t("Save settings") }}</button></div>
    </form>
</template>
