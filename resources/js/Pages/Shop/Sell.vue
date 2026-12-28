<script setup>
import { computed, ref } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { money, pct } from "../../lib/format";
import Field from "../../ui/Field.vue";
import AreaPicker from "../../ui/AreaPicker.vue";

const props = defineProps({ rate: Number, districts: Object });
const me = computed(() => usePage().props.auth.user);
const price = ref(1000);
const fee = computed(() => Math.round(price.value * props.rate) / 100);
const form = useForm({ shop_name: "", division: "", district: "", upozilla: "", union_name: "", city_corporation: "", pouroshova: "", word_number: "", address: "" });
</script>

<template>
    <Head :title="t('Open a shop')" />
    <div class="wrap grid items-start gap-10 pt-10 lg:grid-cols-[1.2fr_1fr]">
        <div>
            <h1 class="text-[clamp(2.2rem,6vw,3.8rem)] leading-[1.02] font-extrabold">{{ t("Your shop, on the busiest street in the country") }}</h1>
            <p class="mt-4 max-w-xl text-lg leading-relaxed">{{ t("Sell anything legal: food, clothes, machines, books or a service. Opening a shop is free. You pay a commission only when something sells.") }}</p>
            <ol class="mt-8 grid max-w-xl gap-5">
                <li v-for="([title, text], i) in [[t('Open the shop'), t('Give it a name and a district. An admin checks new shops before they go live.')], [t('Add products'), t('Photos, price, stock, sizes and colours. Set your own coupons and sale prices.')], [t('Ship and get paid'), t('Your share lands in your wallet when the parcel is delivered. Withdraw to bKash, Nagad, Rocket or a bank.')]]" :key="title" class="grid grid-cols-[2.6rem_1fr] gap-3">
                    <span class="grid size-10 place-items-center rounded-full bg-sun font-sign text-xl font-bold text-[#2b1c00]">{{ num(i + 1) }}</span><span><b class="font-sign text-xl">{{ title }}</b><span class="block text-mute">{{ text }}</span></span>
                </li>
            </ol>
        </div>
        <div class="grid gap-5">
            <section class="card p-5">
                <h2 class="mb-3 text-xl">{{ t("What you keep") }}</h2>
                <Field v-model.number="price" :label="t('If something sells for')" type="number" min="0" suffix="৳" />
                <dl class="num mt-4 grid gap-2"><div class="flex justify-between"><dt class="text-mute">{{ t("Usual commission, :rate", { rate: pct(rate) }) }}</dt><dd>{{ money(fee) }}</dd></div><div class="flex items-baseline justify-between border-t border-line pt-2 font-bold"><dt>{{ t("You keep") }}</dt><dd class="font-sign text-2xl text-leaf">{{ money(price - fee) }}</dd></div></dl>
            </section>
            <form v-if="me" class="card grid gap-4 p-5" @submit.prevent="form.post('/sell')">
                <h2 class="text-xl">{{ t("Open it now") }}</h2>
                <Field v-model="form.shop_name" :label="t('Shop or company name')" required :error="form.errors.shop_name" />
                <AreaPicker :form="form" :districts="districts" />
                <button class="btn" :disabled="form.processing">{{ t("Open my shop") }}</button>
            </form>
            <div v-else class="flex flex-wrap items-center gap-4"><Link href="/register?seller=1" class="btn-sun">{{ t("Open my shop") }}</Link><Link href="/login" class="link">{{ t("I already have an account") }}</Link></div>
        </div>
    </div>
</template>
