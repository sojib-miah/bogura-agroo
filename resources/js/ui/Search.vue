<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import { Search } from "@lucide/vue";
import { clean } from "../lib/format";

const props = defineProps({ filters: Object, placeholder: String });
const q = ref(props.filters.q ?? "");
const go = () => router.get(location.pathname, clean({ ...props.filters, q: q.value }), { preserveState: true, replace: true });
</script>

<template>
    <form class="relative w-full sm:w-72" role="search" @submit.prevent="go">
        <Search :size="18" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-mute" />
        <input v-model="q" type="search" class="input pl-10" :placeholder="placeholder" :aria-label="placeholder" @search="go" />
    </form>
</template>
