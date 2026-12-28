<script setup>
import { onMounted, onUnmounted, ref } from "vue";
import { ChevronLeft, ChevronRight } from "@lucide/vue";

defineOptions({ inheritAttrs: false });
// Native scrolling with arrows on top: swipe, trackpad and keyboard work without a library
const props = defineProps({ label: String, auto: Number, dots: Boolean, arrows: { type: String, default: "-mx-2" } });
const track = ref(null);
const count = ref(0);
const at = ref(0);
const more = ref(false);
let timer, watcher, held = false, used = false;

const measure = () => {
    const t = track.value;
    if (!t) return;
    count.value = t.children.length;
    more.value = t.scrollWidth > t.clientWidth + 4;
    at.value = Math.round(t.scrollLeft / (t.clientWidth || 1));
};
const still = () => matchMedia("(prefers-reduced-motion: reduce)").matches;
const to = (left) => track.value.scrollTo({ left, behavior: still() ? "auto" : "smooth" });
const move = (by) => {
    const t = track.value, end = t.scrollWidth - t.clientWidth;
    // Past either end, wrap around
    if (by > 0 && t.scrollLeft >= end - 4) return to(0);
    if (by < 0 && t.scrollLeft <= 4) return to(end);
    to(t.scrollLeft + by * (props.dots ? t.clientWidth : Math.max(t.children[0]?.offsetWidth ?? 0, t.clientWidth * 0.8)));
};
const press = (by) => { used = true; move(by); };

onMounted(() => {
    measure();
    watcher = new ResizeObserver(measure);
    watcher.observe(track.value);
    // Stops for good once someone takes over, and rests while they are looking at it
    if (props.auto && !still()) timer = setInterval(() => more.value && !held && !used && !document.hidden && move(1), props.auto);
});
onUnmounted(() => { clearInterval(timer); watcher?.disconnect(); });
</script>

<template>
    <section class="relative" v-bind="{ ...$attrs, track: undefined }" :aria-label="label" @mouseenter="held = true" @mouseleave="held = false" @focusin="held = true" @focusout="held = false">
        <div ref="track" class="no-bar flex snap-x snap-mandatory overflow-x-auto" :class="$attrs.track" @scroll.passive="measure" @touchstart.passive="used = true"><slot /></div>
        <template v-if="more">
            <div class="pointer-events-none absolute inset-0 z-10 flex items-center justify-between max-sm:hidden" :class="arrows">
                <button v-for="[by, text, glyph] in [[-1, t('Previous'), ChevronLeft], [1, t('Next'), ChevronRight]]" :key="by" type="button" class="pointer-events-auto grid size-10 place-items-center rounded-full border border-line bg-card text-ink shadow-md transition hover:border-leaf hover:text-leaf" :aria-label="text" @click="press(by)"><component :is="glyph" :size="20" /></button>
            </div>
            <div v-if="dots" class="absolute top-4 right-5 z-10 flex gap-1.5">
                <button v-for="n in count" :key="n" type="button" class="h-2.5 rounded-full transition-all" :class="at === n - 1 ? 'w-7 bg-sun' : 'w-2.5 bg-white/55'" :aria-label="t('Banner :n', { n })" :aria-current="at === n - 1" @click="used = true; to((n - 1) * track.clientWidth)" />
            </div>
        </template>
    </section>
</template>
