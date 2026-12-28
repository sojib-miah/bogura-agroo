<script setup>
import { Head, router } from "@inertiajs/vue3";
import { ref } from "vue";
import Field from "../../ui/Field.vue";
import Status from "../../ui/Status.vue";
import Steps from "../../ui/Steps.vue";

const props = defineProps({ filters: Object, searched: Boolean, order: Object });
const f = ref({ order: "", phone: "", ...props.filters });
</script>

<template>
    <Head :title="t('Track an order')" />
    <div class="wrap max-w-2xl! pt-8">
        <h1 class="mb-5 text-4xl">{{ t("Track an order") }}</h1>
        <form class="card grid gap-4 p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end" @submit.prevent="router.get('/track', f, { preserveState: true })">
            <Field v-model="f.order" :label="t('Order number')" placeholder="BA261227XXXXXX" required />
            <Field v-model="f.phone" :label="t('Mobile number')" type="tel" required />
            <button class="btn">{{ t("Find it") }}</button>
        </form>
        <section v-if="order" class="card mt-5 p-5">
            <p class="mb-5 flex flex-wrap items-center justify-between gap-2"><span><b class="num">{{ order.order_number }}</b> {{ t("from :shop", { shop: order.shop }) }}</span><Status :value="order.status" /></p>
            <Steps :order="order" />
            <p v-if="order.courier" class="mt-5">{{ order.courier }}<template v-if="order.tracking_no">{{ t(", tracking number") }} <b class="num select-all">{{ order.tracking_no }}</b></template></p>
        </section>
        <p v-else-if="searched" class="mt-5 font-medium text-rani" role="alert">{{ t("No order matches that number and phone. Check both and try again.") }}</p>
    </div>
</template>
