<script setup>
import { useForm } from "@inertiajs/vue3";
import { TicketPercent, X } from "@lucide/vue";

defineProps({ cart: Object });
const form = useForm({ code: "" });
const send = () => form.post("/cart/coupon", { preserveScroll: true, onSuccess: () => form.reset() });
const drop = () => { form.code = ""; send(); };
</script>

<template>
    <div v-if="cart.coupon">
        <p class="flex items-center gap-2 rounded-xl bg-leaf-soft py-1 pr-1 pl-3 font-semibold text-leaf"><TicketPercent :size="18" />{{ cart.coupon }}<button type="button" class="ml-auto grid size-9 place-items-center" :aria-label="t('Remove coupon')" @click="drop"><X :size="16" /></button></p>
        <p v-if="cart.coupon_error" class="mt-1.5 text-sm font-medium text-rani" role="alert">{{ cart.coupon_error }}</p>
    </div>
    <form v-else @submit.prevent="send">
        <div class="flex gap-2"><input v-model="form.code" class="input uppercase placeholder:normal-case" :placeholder="t('Coupon code')" :aria-label="t('Coupon code')" required /><button class="btn-line" :disabled="form.processing">{{ t("Apply") }}</button></div>
        <p v-if="form.errors.code" class="mt-1.5 text-sm font-medium text-rani" role="alert">{{ form.errors.code }}</p>
    </form>
</template>
