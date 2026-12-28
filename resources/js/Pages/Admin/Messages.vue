<script setup>
import { router } from "@inertiajs/vue3";
import { dateTime } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
defineProps({ messages: Object });
const opts = { preserveScroll: true };
</script>

<template>
    <PageHead :title="t('Messages')" />
    <div v-if="messages.data.length" class="card divide-y divide-line"><article v-for="m in messages.data" :key="m.id" class="p-4" :class="{ 'border-l-4 border-l-sun': !m.is_read }"><p class="flex flex-wrap items-baseline gap-x-3"><b>{{ m.subject || t('No subject') }}</b><span class="text-sm text-mute">{{ m.name }}, <span class="select-all">{{ m.contact }}</span>, {{ dateTime(m.created_at) }}</span></p><p class="mt-1.5 whitespace-pre-line">{{ m.message }}</p><div class="mt-3 flex gap-2"><button class="btn-line btn-sm" @click="router.post(`/admin/messages/${m.id}`, {}, opts)">{{ m.is_read ? t('Mark as unread') : t('Mark as read') }}</button><button class="btn-bad btn-sm" @click="router.delete(`/admin/messages/${m.id}`, opts)">{{ t("Delete") }}</button></div></article></div>
    <Empty v-else :title="t('No messages')" />
    <Pager :data="messages" />
</template>
