<script setup>
import { Head, Link } from "@inertiajs/vue3";
import GuideBody from "../../ui/GuideBody.vue";
defineProps({ guide: Object, which: String });
</script>

<template>
    <Head :title="guide.title" />
    <div class="wrap pt-8">
        <h1 class="text-4xl">{{ guide.title }}</h1>
        <div class="mt-4 mb-6 flex gap-2"><Link v-for="[key, text] in [['customer', t('For customers')], ['seller', t('For sellers')]]" :key="key" :href="`/help/${key}`" class="chip" :class="{ 'chip-on': key === which }">{{ text }}</Link></div>
        <GuideBody :guide="guide" />
    </div>
</template>
