<script setup>
import { computed } from "vue";

const props = defineProps({ value: String });
const good = "bg-leaf-soft text-leaf";
const wait = "bg-sun/25 text-[#7a5200] dark:text-sun";
const bad = "bg-rani-soft text-rani";
const map = {
    pending: ["Waiting", wait], processing: ["Packing", wait], shipped: ["On the way", wait], completed: ["Delivered", good], cancelled: ["Cancelled", bad], returned: ["Returned", bad],
    approved: ["Approved", good], rejected: ["Rejected", bad], suspended: ["Suspended", bad], requested: ["Return requested", wait],
    paid: ["Paid", good], unpaid: ["Not paid yet", wait], failed: ["Payment refused", bad], due: ["Refund due", bad], done: ["Refunded", good],
    active: ["On sale", good], inactive: ["Hidden", bad], draft: ["Draft", wait],
};
const entry = computed(() => map[props.value] ?? [props.value, "bg-soft text-mute"]);
</script>

<template>
    <span class="inline-block rounded-md px-2 py-0.5 text-[13px] font-semibold whitespace-nowrap" :class="entry[1]"><slot>{{ entry[0] }}</slot></span>
</template>
