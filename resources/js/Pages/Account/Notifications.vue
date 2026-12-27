<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { dateTime } from "../../lib/format";
import AccountNav from "../../ui/AccountNav.vue";
import Empty from "../../ui/Empty.vue";
defineProps({ list: Array });
</script>

<template>
    <Head title="Notifications" />
    <AccountNav>
        <h1 class="mb-4 text-3xl">Notifications</h1>
        <div v-if="list.length" class="card divide-y divide-line overflow-hidden">
            <Link v-for="n in list" :key="n.id" :href="n.data.url" class="flex items-start gap-3 p-4 hover:bg-soft"><i class="mt-2 size-2.5 shrink-0 rounded-full" :class="n.read_at ? 'bg-line' : 'bg-rani'" /><span class="flex-1"><b>{{ n.data.title }}</b><span class="block text-mute">{{ n.data.body }}</span></span><span class="num text-sm text-mute">{{ dateTime(n.created_at) }}</span></Link>
        </div>
        <Empty v-else title="All quiet"><p>News about your orders shows up here.</p></Empty>
    </AccountNav>
</template>
