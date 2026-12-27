<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

// Filter chips backed by one query parameter
const props = defineProps({ tabs: Array, name: { type: String, default: "status" }, value: String, q: String });
const page = usePage();
const path = computed(() => page.url.split("?")[0]);
const url = (v) => {
    const query = new URLSearchParams({ ...(v && { [props.name]: v }), ...(props.q && { q: props.q }) }).toString();
    return path.value + (query ? `?${query}` : "");
};
</script>

<template>
    <nav class="no-bar -mx-1 flex gap-1.5 overflow-x-auto p-1">
        <Link v-for="[v, text] in tabs" :key="v" :href="url(v)" preserve-scroll class="chip" :class="{ 'chip-on': (value ?? '') === v }">{{ text }}</Link>
    </nav>
</template>
