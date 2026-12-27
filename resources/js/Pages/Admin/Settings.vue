<script setup>
import { useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import PageHead from "../../ui/PageHead.vue";

const props = defineProps({ settings: Object });
const { logo, favicon, ...values } = props.settings;
const form = useForm({ ...values, logo: null, favicon: null });
</script>

<template>
    <PageHead title="Settings" />
    <form class="grid gap-5" @submit.prevent="form.post('/admin/settings', { preserveScroll: true, onSuccess: () => form.reset('logo', 'favicon') })">
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><h2 class="text-xl">Commission and money</h2><p class="text-mute">New orders use these. Orders already placed never change.</p></div>
            <Field v-model="form.commission_rate" label="Usual commission" type="number" required suffix="%" hint="A category or a shop can have its own rate." :error="form.errors.commission_rate" />
            <Field v-model="form.min_withdrawal" label="Smallest withdrawal" type="number" required suffix="৳" :error="form.errors.min_withdrawal" />
            <Field v-model="form.cod_collector" class="sm:col-span-2" label="Who collects cash on delivery?" type="select" :options="[['platform', 'The platform: you pay each shop its share'], ['seller', 'The shop: it keeps the cash and owes you the commission']]" :error="form.errors.cod_collector" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-3">
            <h2 class="text-xl sm:col-span-3">Ways to pay</h2>
            <Field v-model="form.pay_cod" class="sm:col-span-3" type="checkbox" label="Cash on delivery" /><p v-if="form.errors.pay_cod" class="text-sm font-medium text-rani sm:col-span-3" role="alert">{{ form.errors.pay_cod }}</p>
            <Field v-for="[k, l] in [['pay_bkash', 'bKash number'], ['pay_nagad', 'Nagad number'], ['pay_rocket', 'Rocket number']]" :key="k" v-model="form[k]" :label="l" hint="Empty switches it off." :error="form.errors[k]" />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">Delivery and approval</h2>
            <Field v-model="form.shipping_inside" label="Delivery inside the shop’s district" type="number" required suffix="৳" :error="form.errors.shipping_inside" /><Field v-model="form.shipping_outside" label="Delivery to other districts" type="number" required suffix="৳" :error="form.errors.shipping_outside" />
            <Field v-model="form.vendor_auto_approve" type="checkbox" label="New shops open right away" hint="Off: you approve each shop first." /><Field v-model="form.product_auto_approve" type="checkbox" label="New products go live right away" hint="Off: you approve each product first." />
        </section>
        <section class="card grid gap-4 p-5 sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">Name and contact</h2>
            <ImageField v-model="form.logo" label="Logo" :current="logo" :error="form.errors.logo" /><ImageField v-model="form.favicon" label="Browser tab icon" :current="favicon" :error="form.errors.favicon" />
            <Field v-model="form.name" label="Site name" required :error="form.errors.name" /><Field v-model="form.tagline" label="Headline on the home page" :error="form.errors.tagline" />
            <Field v-model="form.phone" label="Phone" :error="form.errors.phone" /><Field v-model="form.email" label="Email" type="email" :error="form.errors.email" />
            <Field v-model="form.whatsapp" label="WhatsApp" placeholder="8801712345678" :error="form.errors.whatsapp" /><Field v-model="form.facebook" label="Facebook page" type="url" :error="form.errors.facebook" />
            <Field v-model="form.address" class="sm:col-span-2" label="Address" :error="form.errors.address" />
            <Field v-model="form.notice" label="Notice above the header" placeholder="Eid delivery stops on 18 March" hint="Empty hides it." :error="form.errors.notice" /><Field v-model="form.notice_link" label="Notice opens" placeholder="/products?deals=1" :error="form.errors.notice_link" />
        </section>
        <section class="card grid gap-4 p-5">
            <div><h2 class="text-xl">Pages</h2><p class="text-mute">Start a line with “## ” for a heading or “- ” for a list.</p></div>
            <Field v-for="[k, l] in [['page_about', 'About us'], ['page_returns', 'Returns and refunds'], ['page_terms', 'Terms of service'], ['page_privacy', 'Privacy policy']]" :key="k" v-model="form[k]" :label="l" type="textarea" :rows="5" :error="form.errors[k]" />
        </section>
        <div class="sticky bottom-4"><button class="btn shadow-lg" :disabled="form.processing">Save settings</button></div>
    </form>
</template>
