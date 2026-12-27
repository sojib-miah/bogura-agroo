<script setup>
import { Head } from "@inertiajs/vue3";
import AccountNav from "../../ui/AccountNav.vue";
import Chat from "../../ui/Chat.vue";
defineProps({ threads: Array, messages: Array, active: Object, about: Object });
</script>

<template>
    <Head title="Messages" />
    <AccountNav>
        <h1 class="mb-4 text-3xl" :class="{ 'max-md:sr-only': active }">Messages</h1>
        <Chat :key="active?.key" v-bind="$props" base="/account/messages" empty="Press “Message the shop” on a product or a shop page to start." />
    </AccountNav>
</template>
