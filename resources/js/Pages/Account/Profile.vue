<script setup>
import { place } from "../../lib/format";
import { Head, router, useForm } from "@inertiajs/vue3";
import { Trash2 } from "@lucide/vue";
import AccountNav from "../../ui/AccountNav.vue";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";

const props = defineProps({ user: Object, addresses: Array });
const form = useForm({ name: props.user.name, email: props.user.email ?? "", phone: props.user.phone ?? "", image: null, old_password: "", new_password: "", new_password_confirmation: "" });
const save = () => form.post("/account/profile", { preserveScroll: true, onSuccess: () => form.reset("image", "old_password", "new_password", "new_password_confirmation") });
</script>

<template>
    <Head :title="t('Profile')" />
    <AccountNav>
        <h1 class="mb-4 text-3xl">{{ t("Profile") }}</h1>
        <div class="grid items-start gap-5 lg:grid-cols-[1fr_380px]">
            <form class="card grid gap-4 p-5" @submit.prevent="save">
                <ImageField v-model="form.image" :label="t('Photo')" :current="user.image" :error="form.errors.image" />
                <Field v-model="form.name" :label="t('Name')" required :error="form.errors.name" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-model="form.email" :label="t('Email')" type="email" :hint="t('You can log in with either one.')" :error="form.errors.email" />
                    <Field v-model="form.phone" :label="t('Phone number')" type="tel" :error="form.errors.phone" />
                    <Field v-model="form.new_password" :label="t('New password')" type="password" autocomplete="new-password" :hint="t('Leave empty to keep the old one.')" :error="form.errors.new_password" />
                    <Field v-model="form.new_password_confirmation" :label="t('New password again')" type="password" autocomplete="new-password" />
                </div>
                <Field v-model="form.old_password" :label="t('Current password')" type="password" autocomplete="current-password" :hint="t('Needed only to change your email, phone or password.')" :error="form.errors.old_password" />
                <button class="btn justify-self-start" :disabled="form.processing">{{ t("Save profile") }}</button>
            </form>
            <section class="card p-5">
                <h2 class="mb-2 text-xl">{{ t("Addresses") }}</h2>
                <p v-if="!addresses.length" class="text-mute">{{ t("Addresses you order to are saved here.") }}</p>
                <div v-for="a in addresses" :key="a.id" class="flex items-start gap-2 border-b border-line py-3 last:border-0"><p class="flex-1"><b>{{ a.name }}</b>, {{ a.phone }}<br /><span class="text-mute">{{ place(a) }}</span></p><button class="icon-btn text-rani" :aria-label="t('Remove this address')" @click="router.delete(`/account/addresses/${a.id}`, { preserveScroll: true })"><Trash2 :size="17" /></button></div>
            </section>
        </div>
    </AccountNav>
</template>
