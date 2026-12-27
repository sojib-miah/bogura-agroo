<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import AuthBox from "../../ui/AuthBox.vue";

const form = useForm({ email: "" });
</script>

<template>
    <Head title="Forgot password" />
    <AuthBox title="Forgot your password?">
        <form class="grid gap-4" @submit.prevent="form.post('/forgot-password')">
            <Field v-model="form.email" label="Email" type="email" required autocomplete="email" hint="We will email you a link to choose a new password." :error="form.errors.email" />
            <button class="btn" :disabled="form.processing">Send the link</button>
        </form>
        <template #foot>Signed up with a phone number? <Link href="/contact" class="link">Contact us</Link> to reset it.</template>
    </AuthBox>
</template>
