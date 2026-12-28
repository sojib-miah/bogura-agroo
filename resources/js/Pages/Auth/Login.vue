<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import AuthBox from "../../ui/AuthBox.vue";

const form = useForm({ login: "", password: "", remember: true });
</script>

<template>
    <Head :title="t('Log in')" />
    <AuthBox :title="t('Log in')">
        <form class="grid gap-4" @submit.prevent="form.post('/login', { onError: () => form.reset('password') })">
            <Field v-model="form.login" :label="t('Email or phone number')" required autofocus autocomplete="username" :error="form.errors.login" />
            <Field v-model="form.password" :label="t('Password')" type="password" required autocomplete="current-password" :error="form.errors.password" />
            <div class="flex items-center justify-between gap-3">
                <Field v-model="form.remember" type="checkbox" :label="t('Stay logged in')" />
                <Link href="/forgot-password" class="link">{{ t("Forgot password?") }}</Link>
            </div>
            <button class="btn" :disabled="form.processing">{{ t("Log in") }}</button>
        </form>
        <template #foot>{{ t("New here?") }} <Link href="/register" class="link">{{ t("Create an account") }}</Link></template>
    </AuthBox>
</template>
