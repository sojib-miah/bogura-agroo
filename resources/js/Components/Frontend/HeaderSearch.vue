<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const search = ref("");

function submit() {
    router.get(
        route("home"),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <form @submit.prevent="submit" class="w-full">
        <div class="relative">
            <i
                class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"
            ></i>
            <input
                v-model="search"
                type="search"
                placeholder="Search products..."
                class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-sm text-gray-700 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
            />
        </div>
    </form>
</template>
