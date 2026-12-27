<script setup>
import { Head, Link } from "@inertiajs/vue3";
defineProps({ title: String, html: String });
</script>

<template>
    <Head :title="title" />
    <article class="wrap max-w-3xl! pt-8">
        <h1 class="mb-5 text-4xl">{{ title }}</h1>
        <div v-if="html" class="prose-text" v-html="html" />
        <p v-else class="text-mute">This page has not been written yet. <Link href="/contact" class="link">Contact us</Link> if you have a question.</p>
    </article>
</template>
