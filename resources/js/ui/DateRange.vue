<script setup>
import { reactive } from "vue";
import { router } from "@inertiajs/vue3";
import { Download } from "@lucide/vue";
import { clean } from "../lib/format";
import { t } from "../lib/i18n";
import Field from "./Field.vue";

// From and to dates kept in the address, with quick choices and a CSV of the same days
const props = defineProps({ filters: Object, all: { type: Boolean, default: true } });
const f = reactive({ from: props.filters.from ?? "", to: props.filters.to ?? "" });
const day = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
const now = new Date();
const [y, m] = [now.getFullYear(), now.getMonth()];
const quick = [
    ...(props.all ? [[t("All"), "", ""]] : []), [t("Today"), day(now), day(now)], [t("This month"), day(new Date(y, m, 1)), day(now)],
    [t("Last month"), day(new Date(y, m - 1, 1)), day(new Date(y, m, 0))], [t("This year"), day(new Date(y, 0, 1)), day(now)],
];
const query = (extra) => clean({ ...props.filters, from: f.from, to: f.to, ...extra });
const show = (from = f.from, to = f.to) => router.get(location.pathname, query(Object.assign(f, { from, to })), { preserveScroll: true });
const csv = () => (location.href = `${location.pathname}?${new URLSearchParams(clean({ ...props.filters, csv: 1 }))}`);
</script>

<template>
    <div class="no-print grid gap-2.5">
        <div class="no-bar -mx-1 flex gap-1.5 overflow-x-auto p-1"><button v-for="[name, a, b] in quick" :key="name" type="button" class="chip" :class="{ 'chip-on': (filters.from ?? '') === a && (filters.to ?? '') === b }" @click="show(a, b)">{{ name }}</button></div>
        <form class="flex flex-wrap items-end gap-2.5" @submit.prevent="show()"><Field v-model="f.from" :label="t('From')" type="date" /><Field v-model="f.to" :label="t('To')" type="date" /><button class="btn-line">{{ t("Show") }}</button><button type="button" class="btn-line" @click="csv"><Download :size="17" />{{ t("Download CSV") }}</button></form>
    </div>
</template>
