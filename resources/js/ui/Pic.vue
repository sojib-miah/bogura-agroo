<script setup>
import { icon as find } from "../lib/icons";
import { img, shade } from "../lib/format";
// The photo, or a tinted tile with the category's icon when there is none
defineProps({ src: String, alt: { type: String, default: "" }, icon: String, tone: [Number, String], eager: Boolean });
</script>

<template>
    <img v-if="src" :src="img(src)" :alt="alt" :loading="eager ? 'eager' : 'lazy'" decoding="async" class="size-full object-cover" />
    <span v-else class="grid size-full place-items-center" :style="{ '--t': shade(tone), background: 'color-mix(in srgb, var(--t) 14%, var(--card))', color: 'color-mix(in srgb, var(--t) 75%, var(--ink))' }" role="img" :aria-label="alt">
        <component :is="find(icon)" class="size-[38%]" :stroke-width="1.25" />
    </span>
</template>
