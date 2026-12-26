<script setup>
import Header from "@/Components/Frontend/Header.vue";
import Footer from "@/Components/Frontend/Footer.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const page = usePage();
const flash = computed(() => page.props.flash || {});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-gray-50 dark:bg-gray-900">
        <FlashMessage
            v-if="flash.status"
            :message="flash.status"
            type="success"
            :duration="4000"
        />

        <Header />

        <main class="flex-1">
            <slot />
        </main>

        <Footer />
    </div>
</template>
