<script setup>
import { Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const navItems = [
    { label: "Home", icon: "fa-solid fa-house", href: () => route("home") },
    { label: "Shops", icon: "fa-solid fa-store", href: () => route("home") },
    { label: "Deals", icon: "fa-solid fa-tags", href: () => route("home") },
    { label: "Hot", icon: "fa-solid fa-fire", href: () => route("home") },
];
</script>

<template>
    <nav
        class="flex items-center gap-1 border-t border-gray-100 dark:border-gray-700 py-1"
    >
        <Link
            v-for="item in navItems"
            :key="item.label"
            :href="item.href()"
            class="px-3 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 hover:text-indigo-700 dark:hover:text-indigo-300 transition"
            @click="$emit('click')"
        >
            <i :class="item.icon" class="mr-1"></i>
            {{ item.label }}
        </Link>
    </nav>
</template>
