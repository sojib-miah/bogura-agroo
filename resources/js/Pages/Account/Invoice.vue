<script setup>
import { Head } from "@inertiajs/vue3";
import { date, money } from "../../lib/format";
import Totals from "../../ui/Totals.vue";

defineOptions({ layout: null });
defineProps({ order: Object });
const print = () => window.print();
</script>

<template>
    <Head :title="`Invoice ${order.order_number}`" />
    <main class="mx-auto max-w-3xl p-6 sm:p-10">
        <button class="btn no-print mb-8" @click="print">Print or save as PDF</button>
        <header class="flex flex-wrap justify-between gap-6 border-b-4 border-sun pb-5">
            <div><h1 class="text-3xl">{{ order.vendor.shop_name }}</h1><p>{{ [order.vendor.address, order.vendor.district].filter(Boolean).join(", ") }}</p><p>{{ [order.vendor.phone, order.vendor.email].filter(Boolean).join(" · ") }}</p><p v-if="order.vendor.bin_number">BIN {{ order.vendor.bin_number }}</p></div>
            <div class="num sm:text-right"><p class="font-sign text-2xl font-bold">Invoice</p><p>{{ order.order_number }}</p><p>{{ date(order.created_at) }}</p></div>
        </header>
        <p class="mt-5"><b>{{ order.checkout.name }}</b><br />{{ order.checkout.phone }}<br />{{ [order.checkout.address, order.checkout.upozilla, order.checkout.district].filter(Boolean).join(", ") }}</p>
        <table class="num mt-6 w-full text-left">
            <thead><tr class="border-b border-line"><th class="py-2">Item</th><th class="py-2 pl-4 text-right">Price</th><th class="py-2 pl-4 text-right">Qty</th><th class="py-2 pl-4 text-right">Total</th></tr></thead>
            <tbody><tr v-for="i in order.items" :key="i.id" class="border-b border-line"><td class="py-2.5">{{ i.product_name }}<span v-if="i.variant_name" class="text-mute">, {{ i.variant_name }}</span></td><td class="pl-4 text-right">{{ money(i.price) }}</td><td class="pl-4 text-right">{{ i.quantity }}</td><td class="pl-4 text-right">{{ money(i.price * i.quantity) }}</td></tr></tbody>
        </table>
        <div class="mt-5 ml-auto max-w-xs"><Totals :rows="[['Items', order.subtotal], ['Discount', -order.seller_discount - order.platform_discount], ['Delivery', order.shipping_fee, true], ['VAT', order.tax_amount]]" :total="order.total" /></div>
        <p class="mt-8 text-sm text-mute">Sold by {{ order.vendor.shop_name }} on {{ $page.props.site.name }}. Payment: {{ order.checkout.payment_method === "cod" ? "cash on delivery" : order.checkout.payment_method }}, {{ order.checkout.payment_method === "cod" && order.status === "completed" ? "paid" : order.checkout.payment_status }}.</p>
    </main>
</template>
