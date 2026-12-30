<script setup>
import { delivery } from "../../lib/format";
import { Head, router, useForm } from "@inertiajs/vue3";
import { MapPin, Trash2 } from "@lucide/vue";
import AccountNav from "../../ui/AccountNav.vue";
import AreaPicker from "../../ui/AreaPicker.vue";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";

const props = defineProps({ user: Object, mine: Object, addresses: Array, districts: Object });
const form = useForm({ name: props.user.name, email: props.user.email ?? "", phone: props.user.phone ?? "", image: null, old_password: "", new_password: "", new_password_confirmation: "" });
const save = () => form.post("/account/profile", { preserveScroll: true, onSuccess: () => form.reset("image", "old_password", "new_password", "new_password_confirmation") });

const home = useForm(delivery(props.mine ?? { name: props.user.name, phone: props.user.phone }));
const remove = (a) => router.delete(`/account/addresses/${a.id}`, { preserveScroll: true });
</script>

<template>
    <Head :title="t('Profile')" />
    <AccountNav>
        <h1 class="mb-4 text-3xl">{{ t("Profile") }}</h1>
        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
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
            <form id="address" class="card grid scroll-mt-40 gap-4 p-5" @submit.prevent="home.post('/account/address', { preserveScroll: true })">
                <div>
                    <h2 class="flex items-center gap-2 text-xl"><MapPin :size="20" class="text-leaf" />{{ t("My address") }}</h2>
                    <p class="mt-1 text-mute">{{ t("Filled in for you at checkout. You can still send an order somewhere else.") }}</p>
                </div>
                <p v-if="mine" class="rounded-xl bg-leaf-soft p-3"><b>{{ mine.name }}</b>, <span class="num">{{ mine.phone }}</span><br />{{ mine.full_address }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field v-model="home.name" :label="t('Who receives it')" required autocomplete="name" :error="home.errors.name" />
                    <Field v-model="home.phone" :label="t('Mobile number')" type="tel" required autocomplete="tel" placeholder="01712345678" :error="home.errors.phone" />
                </div>
                <AreaPicker :form="home" :districts="districts" delivery />
                <button class="btn justify-self-start" :disabled="home.processing">{{ t("Save address") }}</button>
            </form>
            <section v-if="addresses.length" class="card p-5 xl:col-start-2">
                <h2 class="mb-2 text-xl">{{ t("Other addresses you ordered to") }}</h2>
                <div v-for="a in addresses" :key="a.id" class="flex items-start gap-2 border-b border-line py-3 last:border-0"><p class="flex-1"><b>{{ a.name }}</b>, {{ a.phone }}<br /><span class="text-mute">{{ a.full_address }}</span></p><button class="icon-btn text-rani" :aria-label="t('Remove this address')" @click="remove(a)"><Trash2 :size="17" /></button></div>
            </section>
        </div>
    </AccountNav>
</template>
