<script setup>
import { Head } from "@inertiajs/vue3";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
</script>

<template>
    <Head title="DashBoard" />
    <FlashMessage
        v-if="$page.props.flash?.status"
        :message="$page.props.flash.status"
        type="success"
    />
    <Layout>
        <h1 class="text-2xl">Home</h1>
        <a><i class="fa-solid fa-trash-arrow-up"></i></a>
    </Layout>
</template>
