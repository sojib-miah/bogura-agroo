<script setup>
import { Head, useForm, usePage } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";

const me = usePage().props.auth.user;
const form = useForm({ name: me?.name ?? "", contact: me?.contact ?? "", subject: "", message: "" });
</script>

<template>
    <Head :title="t('Contact')" />
    <div class="wrap max-w-2xl! pt-8">
        <h1 class="mb-5 text-4xl">{{ t("Contact us") }}</h1>
        <form class="card grid gap-4 p-5 sm:p-7" @submit.prevent="form.post('/contact', { onSuccess: () => form.reset('subject', 'message') })">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field v-model="form.name" :label="t('Your name')" required :error="form.errors.name" />
                <Field v-model="form.contact" :label="t('Email or phone number')" required :error="form.errors.contact" />
            </div>
            <Field v-model="form.subject" :label="t('Subject')" :error="form.errors.subject" />
            <Field v-model="form.message" :label="t('Message')" type="textarea" :rows="6" required :error="form.errors.message" />
            <button class="btn justify-self-start" :disabled="form.processing">{{ t("Send message") }}</button>
        </form>
    </div>
</template>
