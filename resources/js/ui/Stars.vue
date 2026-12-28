<script setup>
import { Star } from "@lucide/vue";
defineProps({ value: Number, size: { type: Number, default: 16 } });
</script>

<template>
    <span class="inline-flex text-sun" role="img" :aria-label="t(':n out of 5 stars', { n: value })">
        <Star v-for="n in 5" :key="n" :size="size" :fill="n <= Math.round(value) ? 'currentColor' : 'none'" />
    </span>
</template>
