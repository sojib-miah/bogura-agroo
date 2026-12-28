<script setup>
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { Printer, Star } from "@lucide/vue";
import { dateTime, money, place, payName } from "../../lib/format";
import AccountNav from "../../ui/AccountNav.vue";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import Pic from "../../ui/Pic.vue";
import Stars from "../../ui/Stars.vue";
import Status from "../../ui/Status.vue";
import Steps from "../../ui/Steps.vue";
import Totals from "../../ui/Totals.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ order: Object, canReturn: Boolean });
const ask = ref(false), kind = ref("cancel");
const form = useForm({ reason: "" });
const open = (k) => { kind.value = k; ask.value = true; };
const send = () => form.post(`/account/orders/${props.order.id}/${kind.value}`, { preserveScroll: true, onSuccess: () => { ask.value = false; form.reset(); } });

const reviewing = ref(false), item = ref(null);
const review = useForm({ rating: 5, comment: "" });
const rate = (i) => { item.value = i; review.rating = i.review?.rating ?? 5; review.comment = i.review?.comment ?? ""; reviewing.value = true; };
</script>

<template>
    <Head :title="t('Order :ordernumber', { ordernumber: order.order_number })" />
    <AccountNav>
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="mr-auto"><h1 class="num text-2xl">{{ order.order_number }}</h1><p class="text-mute">{{ t(":createdat from", { createdat: dateTime(order.created_at) }) }} <Link :href="`/shop/${order.vendor.slug}`" class="link">{{ order.vendor.shop_name }}</Link></p></div>
            <Status :value="order.status" /><Status v-if="order.return_status === 'requested'" value="requested" /><Status v-if="order.refund_status" :value="order.refund_status" />
            <a :href="`/invoice/${order.id}`" target="_blank" class="btn-line btn-sm"><Printer :size="16" />{{ t("Invoice") }}</a>
            <button v-if="order.status === 'pending'" class="btn-bad btn-sm" @click="open('cancel')">{{ t("Cancel order") }}</button>
            <button v-if="canReturn" class="btn-line btn-sm" @click="open('return')">{{ t("Return items") }}</button>
        </div>
        <p v-if="form.errors.status" class="mb-4 font-medium text-rani" role="alert">{{ form.errors.status }}</p>
        <section v-if="!['cancelled', 'returned'].includes(order.status)" class="card mb-5 p-5"><Steps :order="order" /><p v-if="order.courier" class="mt-4 text-center">{{ order.courier }}<template v-if="order.tracking_no">{{ t(", tracking number") }} <b class="num select-all">{{ order.tracking_no }}</b></template></p></section>
        <p v-if="order.cancel_reason && order.status === 'cancelled'" class="card mb-5 p-4"><b>{{ t("Why it was cancelled:") }}</b> {{ t(order.cancel_reason) }}</p>
        <div class="grid items-start gap-5 lg:grid-cols-[1fr_340px]">
            <section class="card divide-y divide-line">
                <article v-for="i in order.items" :key="i.id" class="flex flex-wrap items-center gap-4 p-4">
                    <span class="size-16 overflow-hidden rounded-xl"><Pic :src="i.thumbnail" :tone="order.vendor.id" /></span>
                    <div class="min-w-0 flex-1 basis-48"><Link v-if="i.product" :href="`/product/${i.product.slug}`" class="font-medium hover:text-leaf">{{ i.product_name }}</Link><b v-else>{{ i.product_name }}</b><p class="num text-sm text-mute"><template v-if="i.variant_name">{{ i.variant_name }} · </template>{{ num(i.quantity) }} × {{ money(i.price) }}</p><Stars v-if="i.review" :value="i.review.rating" :size="14" /></div>
                    <button v-if="order.status === 'completed'" class="btn-line btn-sm" @click="rate(i)"><Star :size="15" />{{ i.review ? t('Edit review') : t('Write a review') }}</button>
                    <b class="num font-sign text-lg">{{ money(i.price * i.quantity) }}</b>
                </article>
            </section>
            <div class="grid gap-5">
                <section class="card p-5"><Totals :rows="[[t('Items'), order.subtotal], [t('Discount'), -order.seller_discount - order.platform_discount], [t('Delivery'), order.shipping_fee, true], [t('VAT'), order.tax_amount]]" :total="order.total" /><p class="mt-3 flex flex-wrap items-center gap-2">{{ payName(order.checkout.payment_method) }}<Status v-if="order.checkout.payment_status === 'pending'" value="pending">{{ t("Checking payment") }}</Status><Status v-else :value="order.checkout.payment_method === 'cod' && order.status === 'completed' ? 'paid' : order.checkout.payment_status" /></p></section>
                <section class="card p-5"><h2 class="mb-2 text-lg">{{ t("Going to") }}</h2><p>{{ order.checkout.name }}, {{ order.checkout.phone }}</p><p class="text-mute">{{ place(order.checkout) }}</p></section>
            </div>
        </div>
        <Modal v-model="ask" :title="kind === 'cancel' ? t('Cancel this order?') : t('Return these items')">
            <form class="grid gap-4" @submit.prevent="send"><Field v-model="form.reason" :label="kind === 'cancel' ? t('Reason (optional)') : t('What went wrong?')" type="textarea" :required="kind === 'return'" :error="form.errors.reason || form.errors.status" /><button :class="kind === 'cancel' ? 'btn-bad' : 'btn'" :disabled="form.processing">{{ kind === "cancel" ? t('Cancel order') : t('Request return') }}</button></form>
        </Modal>
        <Modal v-model="reviewing" :title="item?.product_name">
            <form class="grid gap-4" @submit.prevent="review.post(`/account/items/${item.id}/review`, { preserveScroll: true, onSuccess: () => (reviewing = false) })">
                <fieldset class="flex gap-1"><legend class="mb-1 font-medium">{{ t("Your rating") }}</legend><label v-for="n in 5" :key="n" class="cursor-pointer p-1 text-sun has-focus-visible:outline-3"><input v-model="review.rating" type="radio" name="rating" :value="n" class="sr-only" :aria-label="t(':n stars', { n })" /><Star :size="32" :fill="n <= review.rating ? 'currentColor' : 'none'" /></label></fieldset>
                <Field v-model="review.comment" :label="t('What should others know?')" type="textarea" :rows="4" :error="review.errors.comment" />
                <button class="btn" :disabled="review.processing">{{ t("Save review") }}</button>
            </form>
        </Modal>
    </AccountNav>
</template>
