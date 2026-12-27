<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({ data: Object });
const label = (l) => l.replace("&laquo;", "‹").replace("&raquo;", "›").replace("Previous", "Back");
</script>

<template>
    <nav v-if="data.last_page > 1" class="mt-6 flex flex-wrap items-center justify-center gap-1.5" aria-label="Pages">
        <template v-for="(l, i) in data.links" :key="i">
            <Link v-if="l.url" :href="l.url" class="chip num" :class="{ 'chip-on': l.active }" :aria-current="l.active ? 'page' : undefined">{{ label(l.label) }}</Link>
            <span v-else class="chip opacity-40">{{ label(l.label) }}</span>
        </template>
    </nav>
</template>
