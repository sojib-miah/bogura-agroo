<script setup>
import Chat from "../../ui/Chat.vue";
import PageHead from "../../ui/PageHead.vue";
defineProps({ threads: Array, messages: Array, active: Object });
</script>

<template>
    <PageHead :title="t('Messages')" />
    <Chat :key="active?.key" v-bind="$props" base="/seller/messages" :empty="t('When a customer writes to your shop, it shows up here.')" />
</template>
