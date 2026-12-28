<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import { Download } from "@lucide/vue";
import { money } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import Field from "../../ui/Field.vue";
import PageHead from "../../ui/PageHead.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ rows: Array, from: String, to: String });
const f = ref({ from: props.from, to: props.to });
const cols = [["subtotal", t("Sales")], ["seller_discount", t("Shop discounts")], ["platform_discount", t("Site discounts")], ["commission", t("Commission")], ["earning", t("Shop earns")]];
const sum = (key) => props.rows.reduce((all, r) => all + Number(r[key]), 0);
const net = computed(() => sum("commission") - sum("platform_discount"));
</script>

<template>
    <PageHead :title="t('Commission report')"><a :href="`/admin/report?csv=1&from=${from}&to=${to}`" class="btn-line"><Download :size="17" />{{ t("Download CSV") }}</a></PageHead>
    <form class="mb-4 flex flex-wrap items-end gap-3" @submit.prevent="router.get('/admin/report', f, { preserveState: true })"><Field v-model="f.from" :label="t('From')" type="date" required /><Field v-model="f.to" :label="t('To')" type="date" required /><button class="btn">{{ t("Show") }}</button></form>
    <template v-if="rows.length">
        <p class="mb-3 text-lg">{{ t("You made") }} <b class="num text-leaf">{{ money(net) }}</b> {{ t("after paying for your own coupons.") }}</p>
        <div class="table-box"><table class="num"><thead><tr><th>{{ t("Shop") }}</th><th class="text-right">{{ t("Orders") }}</th><th v-for="[k, l] in cols" :key="k" class="text-right">{{ l }}</th></tr></thead><tbody><tr v-for="r in rows" :key="r.id"><td><b>{{ r.shop_name }}</b></td><td class="text-right">{{ num(r.orders) }}</td><td v-for="[k] in cols" :key="k" class="text-right" :class="{ 'font-bold': k === 'commission' }">{{ money(r[k]) }}</td></tr><tr class="bg-soft font-bold"><td>{{ t("Total") }}</td><td class="text-right">{{ num(sum("orders")) }}</td><td v-for="[k] in cols" :key="k" class="text-right">{{ money(sum(k)) }}</td></tr></tbody></table></div>
    </template>
    <Empty v-else :title="t('Nothing was delivered in these days')"><p>{{ t("Commission counts from the day an order is delivered.") }}</p></Empty>
</template>
