<script setup>
import { computed } from "vue";
import { t } from "../lib/i18n";

const props = defineProps({ value: String });
const good = "bg-leaf-soft text-leaf";
const wait = "bg-sun/25 text-[#7a5200] dark:text-sun";
const bad = "bg-rani-soft text-rani";
const map = {
    pending: [t("Waiting"), wait], processing: [t("Packing"), wait], shipped: [t("On the way"), wait], completed: [t("Delivered"), good], cancelled: [t("Cancelled"), bad], returned: [t("Returned"), bad],
    approved: [t("Approved"), good], rejected: [t("Rejected"), bad], suspended: [t("Suspended"), bad], requested: [t("Return requested"), wait],
    paid: [t("Paid"), good], unpaid: [t("Not paid yet"), wait], failed: [t("Payment refused"), bad], due: [t("Refund due"), bad], done: [t("Refunded"), good],
    active: [t("On sale"), good], inactive: [t("Hidden"), bad], draft: [t("Draft"), wait],
};
const entry = computed(() => map[props.value] ?? [props.value, "bg-soft text-mute"]);
</script>

<template>
    <span class="inline-block rounded-md px-2 py-0.5 text-[13px] font-semibold whitespace-nowrap" :class="entry[1]"><slot>{{ entry[0] }}</slot></span>
</template>
