<script setup>
import { Head } from "@inertiajs/vue3";
import { billName } from "../../lib/books";
import { date, money } from "../../lib/format";
import Totals from "../../ui/Totals.vue";

// Narrow enough for an 80 mm receipt printer, and fine on A4
defineOptions({ layout: null });
defineProps({ kind: String, bill: Object, balance: Number, shop: Object });
const print = () => window.print();
</script>

<template>
    <Head :title="`${billName(bill.type)} ${bill.ref}`" />
    <main class="mx-auto max-w-sm p-5 print:p-0">
        <button class="btn no-print mb-6 w-full" @click="print">{{ t("Print or save as PDF") }}</button>
        <header class="border-b-2 border-line pb-3 text-center"><h1 class="text-2xl">{{ shop.shop_name }}</h1><p class="text-sm">{{ shop.full_address }}</p><p class="num text-sm">{{ [shop.phone, shop.email].filter(Boolean).join(" · ") }}</p><p v-if="shop.bin_number" class="text-sm">{{ t("BIN :binnumber", { binnumber: shop.bin_number }) }}</p></header>
        <div class="num flex justify-between gap-3 py-3"><span><b>{{ billName(bill.type) }} {{ bill.ref }}</b><span v-if="bill.parent" class="block text-sm">{{ t("From bill") }} {{ bill.parent.ref }}</span><span v-if="bill.party" class="block">{{ bill.party.name }}<br />{{ bill.party.phone }}</span></span><span>{{ date(bill.date) }}</span></div>
        <p v-if="bill.cancelled_at" class="border-2 border-rani py-1 text-center text-xl font-bold text-rani">{{ t("Cancelled") }}</p>
        <ul class="border-y border-line py-1"><li v-for="i in bill.items" :key="i.id" class="py-1.5">{{ i.name }}<template v-if="i.variant_name">, {{ i.variant_name }}</template><span class="num flex justify-between gap-3"><span>{{ num(i.quantity) }} {{ i.unit ? t(i.unit) : "" }} × {{ money(i.price) }}</span><span>{{ money(i.total) }}</span></span></li></ul>
        <div class="mt-3"><Totals :rows="[[t('Items'), bill.subtotal], [t('Discount'), -bill.discount], [t('Delivery, other'), bill.extra]]" :total="bill.total" /></div>
        <p class="num mt-2 flex justify-between gap-3"><span>{{ t("Paid") }}</span><span>{{ money(Math.abs(bill.paid ?? 0)) }}</span></p>
        <p v-if="balance > 0 && !bill.cancelled_at" class="num mt-2 flex justify-between gap-3 font-bold"><span>{{ t("All dues until today") }}</span><span>{{ money(balance) }}</span></p>
        <p v-if="bill.note" class="mt-3 text-sm">{{ bill.note }}</p>
        <p v-if="bill.type === 'sale'" class="mt-5 text-center">{{ t("Thank you. Come again.") }}</p>
    </main>
</template>
