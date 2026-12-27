<script setup>
import { Head } from "@inertiajs/vue3";
defineProps({ title: String });
</script>

<template>
    <Head :title="title" />
    <div class="mb-4 flex flex-wrap items-center gap-3"><h1 class="mr-auto text-3xl">{{ title }}</h1><slot /></div>
</template>
