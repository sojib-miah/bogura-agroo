<script setup>
import { onMounted, onUnmounted, ref } from "vue";
import { ChevronLeft, ChevronRight } from "@lucide/vue";

// One line of links that scrolls sideways; an arrow shows only on a side that hides something
const row = ref(null);
const left = ref(false), right = ref(false);
let watcher;
const measure = () => {
    const r = row.value;
    if (!r) return;
    left.value = r.scrollLeft > 4;
    right.value = r.scrollLeft < r.scrollWidth - r.clientWidth - 4;
};
const move = (by) => row.value.scrollBy({ left: by * row.value.clientWidth * 0.7, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
onMounted(() => {
    measure();
    watcher = new ResizeObserver(measure);
    watcher.observe(row.value);
    document.fonts?.ready.then(measure); // the web font changes the width
});
onUnmounted(() => watcher?.disconnect());
</script>

<template>
    <div class="relative min-w-0 flex-1">
        <div ref="row" class="no-bar flex gap-6 overflow-x-auto scroll-px-12" @scroll.passive="measure"><slot /></div>
        <div v-if="left" class="pointer-events-none absolute inset-y-0 left-0 flex items-center bg-linear-to-r from-card from-60% to-transparent pr-7">
            <button type="button" class="pointer-events-auto grid size-8 place-items-center rounded-full border border-line bg-card transition hover:border-leaf hover:text-leaf" :aria-label="t('Show earlier menu items')" @click="move(-1)"><ChevronLeft :size="18" /></button>
        </div>
        <div v-if="right" class="pointer-events-none absolute inset-y-0 right-0 flex items-center bg-linear-to-l from-card from-60% to-transparent pl-7">
            <button type="button" class="pointer-events-auto grid size-8 place-items-center rounded-full border border-line bg-card transition hover:border-leaf hover:text-leaf" :aria-label="t('Show more menu items')" @click="move(1)"><ChevronRight :size="18" /></button>
        </div>
    </div>
</template>
