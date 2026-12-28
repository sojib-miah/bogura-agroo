<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import Field from "../../ui/Field.vue";
import AuthBox from "../../ui/AuthBox.vue";

const props = defineProps({ token: String, email: String });
const form = useForm({ token: props.token, email: props.email ?? "", password: "", password_confirmation: "" });
</script>

<template>
    <Head :title="t('Choose a new password')" />
    <AuthBox :title="t('Choose a new password')">
        <form class="grid gap-4" @submit.prevent="form.post('/reset-password')">
            <Field v-model="form.email" :label="t('Email')" type="email" required autocomplete="email" :error="form.errors.email" />
            <Field v-model="form.password" :label="t('New password')" type="password" required minlength="6" autocomplete="new-password" :error="form.errors.password" />
            <Field v-model="form.password_confirmation" :label="t('New password again')" type="password" required autocomplete="new-password" />
            <button class="btn" :disabled="form.processing">{{ t("Save password") }}</button>
        </form>
    </AuthBox>
</template>
