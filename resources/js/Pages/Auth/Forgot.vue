<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import AuthBox from "../../ui/AuthBox.vue";

const form = useForm({ email: "" });
</script>

<template>
    <Head :title="t('Forgot password')" />
    <AuthBox :title="t('Forgot your password?')">
        <form class="grid gap-4" @submit.prevent="form.post('/forgot-password')">
            <Field v-model="form.email" :label="t('Email')" type="email" required autocomplete="email" :hint="t('We will email you a link to choose a new password.')" :error="form.errors.email" />
            <button class="btn" :disabled="form.processing">{{ t("Send the link") }}</button>
        </form>
        <template #foot>{{ t("Signed up with a phone number?") }} <Link href="/contact" class="link">{{ t("Contact us") }}</Link> {{ t("to reset it.") }}</template>
    </AuthBox>
</template>
