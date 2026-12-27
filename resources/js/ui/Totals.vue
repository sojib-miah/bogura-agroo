<script setup>
import { money } from "../lib/format";
defineProps({ rows: Array, total: [Number, String], totalLabel: { type: String, default: "Total" } });
</script>

<template>
    <dl class="num grid gap-2">
        <div v-for="[label, value, always] in rows.filter((r) => Number(r[1]) || r[2])" :key="label" class="flex justify-between gap-4"><dt class="text-mute">{{ label }}</dt><dd>{{ money(value) }}</dd></div>
        <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3 text-lg font-bold"><dt>{{ totalLabel }}</dt><dd class="font-sign text-2xl">{{ money(total) }}</dd></div>
    </dl>
</template>
