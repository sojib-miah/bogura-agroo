<script setup>
import GuideBody from "../../ui/GuideBody.vue";
import PageHead from "../../ui/PageHead.vue";
defineProps({ guide: Object });
</script>

<template>
    <PageHead :title="guide.title" />
    <GuideBody :guide="guide" />
</template>
