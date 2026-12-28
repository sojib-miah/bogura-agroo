<script setup>
import { computed, ref } from "vue";
import { Link, router, useForm, usePage } from "@inertiajs/vue3";
import { Printer } from "@lucide/vue";
import { dateTime, money, payName, pct, place } from "../../lib/format";
import { complain } from "../../lib/toast";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pic from "../../ui/Pic.vue";
import Status from "../../ui/Status.vue";
import Steps from "../../ui/Steps.vue";
import Totals from "../../ui/Totals.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ order: Object, base: String });
const o = computed(() => props.order);
const admin = props.base === "/admin";
const me = usePage().props.auth.user;
const may = (p) => !admin || me.super || me.can.includes(p);
const url = `${props.base}/orders/${props.order.id}`;
const locked = computed(() => o.value.checkout.payment_status === "pending");
const next = computed(() => ({ pending: ["processing", t("Start packing")], processing: ["shipped", t("Hand to courier")], shipped: ["completed", t("Mark as delivered")] })[o.value.status]);
const canCancel = computed(() => ["pending", "processing", ...(admin ? ["shipped"] : [])].includes(o.value.status));

const box = ref(false);
const form = useForm({ status: "", courier: "", tracking_no: "", cancel_reason: "" });
const go = (status) => {
    form.clearErrors();
    form.status = status;
    if (status === "shipped" || status === "cancelled") return (box.value = true);
    if (status !== "completed" || confirm(t("Has the customer received the parcel? This settles the money and cannot be undone."))) send();
};
const send = () => form.post(`${url}/status`, { preserveScroll: true, onSuccess: () => (box.value = false), onError: (e) => e.status && complain(e) });
const answer = (accept) => confirm(accept ? t("Accept the return? The sale is taken back out of the wallet.") : t("Decline this return?")) && router.post(`${url}/return`, { accept }, { preserveScroll: true, onError: complain });
const refunded = () => confirm(t("Have you sent :total back to the customer?", { total: money(o.value.total) })) && router.post(`${url}/refunded`, {}, { preserveScroll: true });
</script>

<template>
    <PageHead :title="order.order_number">
        <a :href="`/invoice/${order.id}`" target="_blank" class="btn-line"><Printer :size="17" />{{ t("Invoice") }}</a>
        <template v-if="may('edit orders')"><button v-if="canCancel" class="btn-bad" @click="go('cancelled')">{{ t("Cancel") }}</button><button v-if="next" class="btn" :disabled="locked || form.processing" @click="go(next[0])">{{ next[1] }}</button></template>
    </PageHead>
    <p class="-mt-2 mb-5 flex flex-wrap items-center gap-2 text-mute">{{ dateTime(order.created_at) }}<template v-if="admin">, {{ order.vendor.shop_name }}</template><Status :value="order.status" /><Status v-if="order.refund_status" :value="order.refund_status" /></p>
    <p v-if="locked" class="card mb-5 border-sun p-4">{{ admin ? t('This payment has not been checked yet.') : t('An admin is checking the payment. You can pack once it is verified.') }} <Link v-if="admin && may('manage payments')" href="/admin/payments" class="link">{{ t("Check payments") }}</Link></p>
    <section v-if="order.return_status === 'requested'" class="card mb-5 flex flex-wrap items-center gap-3 border-sun p-4"><p class="flex-1 basis-64"><b>{{ t("The customer wants to return this.") }}</b> {{ order.return_reason }}</p><template v-if="may('edit orders')"><button class="btn-bad btn-sm" @click="answer(false)">{{ t("Decline") }}</button><button class="btn btn-sm" @click="answer(true)">{{ t("Accept return") }}</button></template></section>
    <section v-if="order.refund_status === 'due'" class="card mb-5 flex flex-wrap items-center gap-3 border-sun p-4"><p class="flex-1 basis-64"><b>{{ t(":total has to go back to the customer.", { total: money(order.total) }) }}</b> {{ order.cash_collector === "seller" ? t('The shop collected this cash, so the shop returns it.') : t('The platform holds this money, so the platform returns it.') }}</p><button v-if="admin && may('manage payments')" class="btn btn-sm" @click="refunded">{{ t("Refund sent") }}</button></section>
    <section v-if="!['cancelled', 'returned'].includes(order.status)" class="card mb-5 p-5"><Steps :order="order" /><p v-if="order.courier || order.tracking_no" class="mt-4 text-center">{{ [order.courier, order.tracking_no].filter(Boolean).join(", ") }}</p></section>
    <p v-if="order.status === 'cancelled'" class="card mb-5 p-4"><b>{{ t("Why it was cancelled:") }}</b> {{ t(order.cancel_reason) }}</p>

    <div class="grid items-start gap-5 lg:grid-cols-[1fr_330px]">
        <div class="table-box"><table>
            <thead><tr><th>{{ t("Item") }}</th><th class="text-right">{{ t("Price") }}</th><th class="text-right">{{ t("Qty") }}</th><th class="text-right">{{ t("Commission") }}</th><th class="text-right">{{ t("You get") }}</th></tr></thead>
            <tbody><tr v-for="i in order.items" :key="i.id"><td><div class="flex min-w-52 items-center gap-3"><span class="size-12 shrink-0 overflow-hidden rounded-lg"><Pic :src="i.thumbnail" :tone="order.vendor_id" /></span><span><b>{{ i.product_name }}</b><span v-if="i.variant_name" class="block text-mute">{{ i.variant_name }}</span></span></div></td><td class="num text-right">{{ money(i.price) }}</td><td class="num text-right">{{ num(i.quantity) }}</td><td class="num text-right">{{ money(i.commission_amount) }}<span class="block text-mute">{{ pct(i.commission_rate) }}</span></td><td class="num text-right font-bold">{{ money(i.vendor_amount) }}</td></tr></tbody>
        </table></div>
        <div class="grid gap-5">
            <section class="card p-5"><h2 class="mb-2 text-lg">{{ t("Deliver to") }}</h2><p><b>{{ order.checkout.name }}</b><br /><a :href="`tel:${order.checkout.phone}`" class="link num">{{ order.checkout.phone }}</a></p><p class="mt-1">{{ [place(order.checkout), t(order.checkout.division)].filter(Boolean).join(", ") }}</p><Link v-if="$page.url.startsWith('/seller')" :href="`/seller/messages/${order.user_id}`" class="link mt-2 inline-block">{{ t("Message the customer") }}</Link><p v-if="order.checkout.note" class="mt-3 rounded-xl bg-soft p-3">{{ order.checkout.note }}</p></section>
            <section class="card p-5">
                <Totals :rows="[[t('Items'), order.subtotal], [t('Shop discount'), -order.seller_discount], [t('Site discount'), -order.platform_discount], [t('Delivery'), order.shipping_fee, true], [t('VAT'), order.tax_amount]]" :total="order.total" :total-label="t('Customer pays')" />
                <dl class="num mt-4 grid gap-2 border-t border-line pt-3"><div class="flex justify-between"><dt class="text-mute">{{ t("Platform commission") }}</dt><dd>{{ money(order.commission_amount) }}</dd></div><div class="flex justify-between font-bold"><dt>{{ t("Shop earns") }}</dt><dd class="text-leaf">{{ money(order.vendor_earning) }}</dd></div></dl>
                <p class="mt-3 text-sm text-mute">{{ order.checkout.payment_method === "cod" ? order.cash_collector === 'seller' ? t('Cash on delivery, collected by the shop.') : t('Cash on delivery, collected by the platform.') : t('Paid with :paymentmethod.', { paymentmethod: payName(order.checkout.payment_method) }) }}</p>
            </section>
        </div>
    </div>

    <Modal v-model="box" :title="form.status === 'shipped' ? t('Hand to courier') : t('Cancel this order')">
        <form class="grid gap-4" @submit.prevent="send">
            <template v-if="form.status === 'shipped'"><Field v-model="form.courier" :label="t('Courier')" :placeholder="t('Pathao, Steadfast, own delivery')" :error="form.errors.courier" /><Field v-model="form.tracking_no" :label="t('Tracking number')" :error="form.errors.tracking_no" /></template>
            <Field v-else v-model="form.cancel_reason" :label="t('Reason, shown to the customer')" required :error="form.errors.cancel_reason" />
            <button :class="form.status === 'shipped' ? 'btn' : 'btn-bad'" :disabled="form.processing">{{ form.status === "shipped" ? t('It is on the way') : t('Cancel order') }}</button>
        </form>
    </Modal>
</template>
