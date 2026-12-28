<script setup>
import { Head } from "@inertiajs/vue3";
import { date, money, payName, place } from "../../lib/format";
import Totals from "../../ui/Totals.vue";

defineOptions({ layout: null });
defineProps({ order: Object });
const print = () => window.print();
</script>

<template>
    <Head :title="t('Invoice :ordernumber', { ordernumber: order.order_number })" />
    <main class="mx-auto max-w-3xl p-6 sm:p-10">
        <button class="btn no-print mb-8" @click="print">{{ t("Print or save as PDF") }}</button>
        <header class="flex flex-wrap justify-between gap-6 border-b-4 border-sun pb-5">
            <div><h1 class="text-3xl">{{ order.vendor.shop_name }}</h1><p>{{ [order.vendor.address, t(order.vendor.district)].filter(Boolean).join(", ") }}</p><p>{{ [order.vendor.phone, order.vendor.email].filter(Boolean).join(" · ") }}</p><p v-if="order.vendor.bin_number">{{ t("BIN :binnumber", { binnumber: order.vendor.bin_number }) }}</p></div>
            <div class="num sm:text-right"><p class="font-sign text-2xl font-bold">{{ t("Invoice") }}</p><p>{{ order.order_number }}</p><p>{{ date(order.created_at) }}</p></div>
        </header>
        <p class="mt-5"><b>{{ order.checkout.name }}</b><br />{{ order.checkout.phone }}<br />{{ place(order.checkout) }}</p>
        <table class="num mt-6 w-full text-left">
            <thead><tr class="border-b border-line"><th class="py-2">{{ t("Item") }}</th><th class="py-2 pl-4 text-right">{{ t("Price") }}</th><th class="py-2 pl-4 text-right">{{ t("Qty") }}</th><th class="py-2 pl-4 text-right">{{ t("Total") }}</th></tr></thead>
            <tbody><tr v-for="i in order.items" :key="i.id" class="border-b border-line"><td class="py-2.5">{{ i.product_name }}<span v-if="i.variant_name" class="text-mute">, {{ i.variant_name }}</span></td><td class="pl-4 text-right">{{ money(i.price) }}</td><td class="pl-4 text-right">{{ num(i.quantity) }}</td><td class="pl-4 text-right">{{ money(i.price * i.quantity) }}</td></tr></tbody>
        </table>
        <div class="mt-5 ml-auto max-w-xs"><Totals :rows="[[t('Items'), order.subtotal], [t('Discount'), -order.seller_discount - order.platform_discount], [t('Delivery'), order.shipping_fee, true], [t('VAT'), order.tax_amount]]" :total="order.total" /></div>
        <p class="mt-8 text-sm text-mute">{{ t("Sold by :shop on :site. Payment: :method, :status.", { shop: order.vendor.shop_name, site: $page.props.site.name, method: payName(order.checkout.payment_method), status: t({ paid: "Paid", pending: "Waiting", failed: "Payment refused" }[order.checkout.payment_method === "cod" && order.status === "completed" ? "paid" : order.checkout.payment_status] ?? "Not paid yet") }) }}</p>
    </main>
</template>
