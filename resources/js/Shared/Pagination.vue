<script setup>
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps({
    links: {
        type: Array,
        default: () => [],
    },
});

/* ---------- Parse page number ---------- */
function parsePageNumber(label) {
    const num = parseInt(label);
    return isNaN(num) ? null : num;
}

/* ---------- Build filtered links with ellipsis ---------- */
const filteredLinks = computed(() => {
    const pages = props.links.map((link, index) => ({
        ...link,
        index,
        page: parsePageNumber(link.label),
        isArrow: parsePageNumber(link.label) === null && link.url !== null,
    }));

    const current = pages.find((p) => p.active)?.page ?? 1;
    const totalPages = pages.filter((p) => p.page !== null).length;

    const result = [];

    for (let i = 0; i < pages.length; i++) {
        const p = pages[i];

        if (
            p.isArrow ||
            p.page === 1 ||
            p.page === 2 ||
            p.page === 3 ||
            p.page === totalPages ||
            p.page === totalPages - 1 ||
            p.page === totalPages - 2 ||
            Math.abs(p.page - current) <= 1 ||
            p.url === null
        ) {
            result.push(p);
        } else if (
            result.length === 0 ||
            result[result.length - 1].separator !== true
        ) {
            result.push({ separator: true });
        }
    }

    return result;
});

/* ---------- Smart mobile: show fewer pages ---------- */
const isMobile = computed(() => {
    if (typeof window === "undefined") return false;
    return window.innerWidth < 640;
});

/* For mobile, collapse further: only current ± 1 + first + last */
const mobileLinks = computed(() => {
    const pages = props.links.map((link, index) => ({
        ...link,
        index,
        page: parsePageNumber(link.label),
        isArrow: parsePageNumber(link.label) === null && link.url !== null,
    }));

    const current = pages.find((p) => p.active)?.page ?? 1;
    const totalPages = pages.filter((p) => p.page !== null).length;

    const result = [];
    for (let i = 0; i < pages.length; i++) {
        const p = pages[i];
        if (
            p.isArrow ||
            p.page === 1 ||
            p.page === totalPages ||
            Math.abs(p.page - current) <= 1 ||
            p.url === null
        ) {
            result.push(p);
        } else if (
            result.length === 0 ||
            result[result.length - 1].separator !== true
        ) {
            result.push({ separator: true });
        }
    }
    return result;
});

const displayLinks = computed(() =>
    isMobile.value ? mobileLinks.value : filteredLinks.value,
);
</script>

<template>
    <div
        v-if="links && links.length > 1"
        class="flex flex-wrap items-center justify-center sm:justify-end gap-1.5 sm:gap-2 mt-4"
    >
        <template v-for="(link, key) in displayLinks" :key="key">
            <!-- Ellipsis -->
            <span
                v-if="link.separator"
                class="inline-flex items-center justify-center min-w-9 h-9 px-2 text-sm text-gray-400 dark:text-gray-500 cursor-default select-none"
                aria-hidden="true"
            >
                …
            </span>

            <!-- Disabled -->
            <span
                v-else-if="!link.url"
                class="inline-flex items-center justify-center min-w-9 h-9 px-2 text-sm text-gray-400 dark:text-gray-600 border border-gray-200 dark:border-gray-700 rounded-lg cursor-not-allowed select-none"
                v-html="link.label"
            />

            <!-- Active / Normal -->
            <Link
                v-else
                :href="link.url"
                class="inline-flex items-center justify-center min-w-9 h-9 px-2 sm:px-3 text-sm font-medium border rounded-lg transition-all duration-150"
                :class="
                    link.active
                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                        : 'bg-white text-gray-700 border-gray-200 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-700 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700 dark:hover:bg-indigo-900/40 dark:hover:border-indigo-700 dark:hover:text-indigo-300'
                "
                v-html="link.label"
                :aria-current="link.active ? 'page' : undefined"
            />
        </template>
    </div>
</template>

<style scoped>
/* 
import Pagination from "@/Shared/Pagination.vue";
<Pagination :links="menuList.links" />  
*/
</style>
