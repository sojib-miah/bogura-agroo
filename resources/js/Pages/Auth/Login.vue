<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import AuthBox from "../../ui/AuthBox.vue";

const form = useForm({ login: "", password: "", remember: true });
</script>

<template>
    <Head title="Log in" />
    <AuthBox title="Log in">
        <form class="grid gap-4" @submit.prevent="form.post('/login', { onError: () => form.reset('password') })">
            <Field v-model="form.login" label="Email or phone number" required autofocus autocomplete="username" :error="form.errors.login" />
            <Field v-model="form.password" label="Password" type="password" required autocomplete="current-password" :error="form.errors.password" />
            <div class="flex items-center justify-between gap-3">
                <Field v-model="form.remember" type="checkbox" label="Stay logged in" />
                <Link href="/forgot-password" class="link">Forgot password?</Link>
            </div>
            <button class="btn" :disabled="form.processing">Log in</button>
        </form>
        <template #foot>New here? <Link href="/register" class="link">Create an account</Link></template>
    </AuthBox>
</template>
