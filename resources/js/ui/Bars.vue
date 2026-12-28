<script setup>
import { computed, ref } from "vue";
import { count, date, money } from "../lib/format";

const props = defineProps({ data: Array, label: String });
const max = computed(() => Math.max(...props.data.map((d) => d.amount), 1));
const total = computed(() => props.data.reduce((all, d) => all + d.amount, 0));
const at = ref(null);
</script>

<template>
    <figure class="card p-5">
        <figcaption class="flex flex-wrap items-baseline justify-between gap-2">
            <span class="font-medium">{{ t(":label, last 30 days", { label }) }}</span>
            <span class="num text-mute">
                <template v-if="at">{{ date(at.day) }}: <b class="text-ink">{{ money(at.amount) }}</b> {{ count(at.orders, "from :n order", "from :n orders") }}</template>
                <b v-else class="text-ink">{{ money(total) }}</b>
            </span>
        </figcaption>
        <div class="mt-4 flex h-36 items-end border-b border-line" role="img" :aria-label="t(':label: :total in the last 30 days', { label, total: money(total) })" @mouseleave="at = null">
            <div v-for="d in data" :key="d.day" class="flex h-full flex-1 items-end px-px" @mouseenter="at = d" @click="at = d">
                <div class="w-full rounded-t-sm transition-colors" :class="at === d ? 'bg-sun' : 'bg-leaf'" :style="{ height: d.amount ? `max(${(d.amount / max) * 100}%, 3px)` : '0' }" />
            </div>
        </div>
        <div class="num mt-1.5 flex justify-between text-[13px] text-mute"><span>{{ date(data[0].day) }}</span><span>{{ t("Today") }}</span></div>
    </figure>
</template>
