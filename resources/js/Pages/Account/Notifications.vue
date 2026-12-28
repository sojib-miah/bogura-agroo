<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { dateTime, notice } from "../../lib/format";
import AccountNav from "../../ui/AccountNav.vue";
import Empty from "../../ui/Empty.vue";
defineProps({ list: Array });
</script>

<template>
    <Head :title="t('Notifications')" />
    <AccountNav>
        <h1 class="mb-4 text-3xl">{{ t("Notifications") }}</h1>
        <div v-if="list.length" class="card divide-y divide-line overflow-hidden">
            <Link v-for="n in list" :key="n.id" :href="n.data.url" class="flex items-start gap-3 p-4 hover:bg-soft"><i class="mt-2 size-2.5 shrink-0 rounded-full" :class="n.read_at ? 'bg-line' : 'bg-rani'" /><span class="flex-1"><b>{{ notice(n.data.title, n.data.put) }}</b><span class="block text-mute">{{ notice(n.data.body, n.data.put) }}</span></span><span class="num text-sm text-mute">{{ dateTime(n.created_at) }}</span></Link>
        </div>
        <Empty v-else :title="t('All quiet')"><p>{{ t("News about your orders shows up here.") }}</p></Empty>
    </AccountNav>
</template>
