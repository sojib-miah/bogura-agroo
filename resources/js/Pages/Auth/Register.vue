<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ShoppingBag, Store } from "@lucide/vue";
import Field from "../../ui/Field.vue";
import Place from "../../ui/Place.vue";
import AuthBox from "../../ui/AuthBox.vue";

const props = defineProps({ seller: Boolean, districts: Object });
const form = useForm({ name: "", login: "", password: "", password_confirmation: "", as_vendor: props.seller, shop_name: "", division: "", district: "" });
</script>

<template>
    <Head title="Create an account" />
    <AuthBox title="Create an account" wide>
        <form class="grid gap-4" @submit.prevent="form.post('/register', { onError: () => form.reset('password', 'password_confirmation') })">
            <fieldset class="grid grid-cols-2 gap-3">
                <legend class="mb-1.5 font-medium">What will you do here?</legend>
                <label v-for="[value, text, note, glyph] in [[false, 'Buy', 'Shop from every stall', ShoppingBag], [true, 'Sell', 'Open a shop or company page', Store]]" :key="text" class="cursor-pointer rounded-xl border-2 p-3.5 transition has-focus-visible:outline-3 has-focus-visible:outline-sun" :class="form.as_vendor === value ? 'border-leaf bg-leaf-soft' : 'border-line'">
                    <input v-model="form.as_vendor" type="radio" name="kind" :value="value" class="sr-only" />
                    <component :is="glyph" :size="22" class="text-leaf" />
                    <b class="mt-1.5 block">{{ text }}</b><span class="text-sm text-mute">{{ note }}</span>
                </label>
            </fieldset>
            <Field v-model="form.name" label="Your name" required autocomplete="name" :error="form.errors.name" />
            <Field v-model="form.login" label="Email or phone number" required autocomplete="username" hint="You will log in with this." :error="form.errors.login" />
            <div class="grid gap-4 sm:grid-cols-2">
                <Field v-model="form.password" label="Password" type="password" required minlength="6" autocomplete="new-password" hint="At least 6 characters" :error="form.errors.password" />
                <Field v-model="form.password_confirmation" label="Password again" type="password" required autocomplete="new-password" />
            </div>
            <template v-if="form.as_vendor">
                <Field v-model="form.shop_name" label="Shop or company name" required :error="form.errors.shop_name" />
                <div class="grid gap-4 sm:grid-cols-2"><Place v-model:division="form.division" v-model:district="form.district" :districts="districts" :errors="form.errors" /></div>
            </template>
            <button class="btn" :disabled="form.processing">{{ form.as_vendor ? "Open my shop" : "Create account" }}</button>
        </form>
        <template #foot>Already have an account? <Link href="/login" class="link">Log in</Link></template>
    </AuthBox>
</template>
