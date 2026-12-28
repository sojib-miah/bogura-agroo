<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({ to: String });
const now = ref(Date.now());
const left = computed(() => Math.max(0, Math.floor((new Date(props.to) - now.value) / 1000)));
const two = (n) => String(n).padStart(2, "0");
const parts = computed(() => {
    const s = left.value, days = Math.floor(s / 86400);
    return [...(days ? [[days, "d"]] : []), [two(Math.floor(s / 3600) % 24), "h"], [two(Math.floor(s / 60) % 60), "m"], [two(s % 60), "s"]];
});
let timer;
onMounted(() => (timer = setInterval(() => {
    now.value = Date.now();
    if (!left.value) {
        clearInterval(timer);
        router.reload(); // prices went back up
    }
}, 1000)));
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <span class="num inline-flex gap-1 font-sign font-bold" role="timer">
        <span v-for="[n, unit] in parts" :key="unit" class="min-w-10 rounded-lg bg-[#c8174f] px-1.5 py-0.5 text-center text-white">{{ num(n) }}<small class="ml-px font-medium">{{ t(unit) }}</small></span>
    </span>
</template>
