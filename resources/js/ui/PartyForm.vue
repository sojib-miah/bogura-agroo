<script setup>
import { useForm } from "@inertiajs/vue3";
import Field from "./Field.vue";

// Add or change a customer or supplier in the shop's books
const props = defineProps({ people: String, party: Object });
const emit = defineEmits(["done"]);
const p = props.party ?? {};
const form = useForm({ name: p.name ?? "", phone: p.phone ?? "", email: p.email ?? "", address: p.address ?? "", note: p.note ?? "", opening: p.opening || "" });
</script>

<template>
    <form class="grid gap-4" @submit.prevent="form.post(`/seller/${people}${p.id ? `/${p.id}` : ''}`, { preserveScroll: true, onSuccess: () => emit('done') })">
        <Field v-model="form.name" :label="t('Name')" required :error="form.errors.name" />
        <div class="grid gap-4 sm:grid-cols-2">
            <Field v-model="form.phone" :label="t('Phone number')" type="tel" :error="form.errors.phone" />
            <Field v-model="form.email" :label="t('Email')" type="email" :error="form.errors.email" />
        </div>
        <Field v-model="form.address" :label="t('Address')" :error="form.errors.address" />
        <Field v-model="form.opening" :label="t('Due from before')" type="number" suffix="৳" :hint="people === 'customers' ? t('What this customer already owed you when you started here.') : t('What you already owed this supplier when you started here.')" :error="form.errors.opening" />
        <Field v-model="form.note" :label="t('Note')" type="textarea" :rows="2" :error="form.errors.note" />
        <button class="btn" :disabled="form.processing">{{ t("Save") }}</button>
    </form>
</template>
