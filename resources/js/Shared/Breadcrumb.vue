<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    overrides: {
        type: Object,
        default: () => ({}),
    },
    routeNameOverrides: {
        type: Object,
        default: () => ({}),
    },
});

const pathname = typeof window !== "undefined" ? window.location.pathname : "/";
const rawSegments = pathname.split("/").filter(Boolean);

const segments = computed(() => rawSegments);

/* ---------- Format label ---------- */
function formatLabel(str) {
    if (!str) return "";
    return str
        .replace(/([a-z])([A-Z])/g, "$1 $2")
        .replace(/[_-]/g, " ")
        .replace(/\b\w/g, (c) => c.toUpperCase());
}

/* ---------- Cumulative path ---------- */
function cumulativePath(index) {
    return "/" + rawSegments.slice(0, index + 1).join("/");
}

/* ---------- Breadcrumbs ---------- */
const breadcrumbs = computed(() => {
    const crumbs = [];

    segments.value.forEach((seg, idx) => {
        const path = cumulativePath(idx);
        const isLast = idx === segments.value.length - 1;

        const overrideByPath = props.overrides[path];

        let label =
            typeof overrideByPath === "object" && overrideByPath.label
                ? overrideByPath.label
                : typeof overrideByPath === "string"
                  ? overrideByPath
                  : formatLabel(seg);

        let routeOverride =
            typeof overrideByPath === "object" && overrideByPath.route
                ? overrideByPath.route
                : null;

        crumbs.push({
            label,
            href: routeOverride || path,
            isLast,
        });
    });

    return crumbs;
});

/* ---------- Smart truncation for mobile ---------- */
/* Show: Home / … / second-last / last  (when more than 3 crumbs) */
const visibleCrumbs = computed(() => {
    const all = breadcrumbs.value;
    if (all.length <= 3) return all;

    return [
        { ...all[0], isEllipsis: false },
        { label: "…", href: null, isEllipsis: true },
        ...all.slice(-2),
    ];
});
</script>

<template>
    <nav
        class="mb-4 flex items-center flex-wrap gap-1 sm:gap-2 text-sm sm:text-base font-robo text-gray-500 dark:text-gray-400"
        aria-label="Breadcrumb"
    >
        <!-- Home -->
        <Link
            href="/"
            class="inline-flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline underline-offset-2 transition-colors"
        >
            <i class="fa-solid fa-house text-xs"></i>
            <span class="hidden sm:inline">Home</span>
        </Link>

        <!-- No segments -->
        <template v-if="breadcrumbs.length === 0">
            <i
                class="fa-solid fa-chevron-right text-[10px] text-gray-300 dark:text-gray-600"
            ></i>
            <span class="text-gray-800 dark:text-gray-200 font-semibold">
                Home
            </span>
        </template>

        <!-- Segments -->
        <template v-else>
            <template
                v-for="(crumb, i) in visibleCrumbs"
                :key="(crumb.href || crumb.label) + '-' + i"
            >
                <!-- Separator -->
                <i
                    class="fa-solid fa-chevron-right text-[10px] text-gray-300 dark:text-gray-600"
                ></i>

                <!-- Ellipsis -->
                <span
                    v-if="crumb.isEllipsis"
                    class="text-gray-400 dark:text-gray-500 px-1"
                    aria-hidden="true"
                >
                    …
                </span>

                <!-- Link (not last) -->
                <Link
                    v-else-if="!crumb.isLast"
                    :href="crumb.href"
                    class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline underline-offset-2 transition-colors truncate max-w-[140px] sm:max-w-none"
                >
                    {{ crumb.label }}
                </Link>

                <!-- Current (last) -->
                <span
                    v-else
                    class="text-gray-800 dark:text-gray-100 font-semibold truncate max-w-[160px] sm:max-w-none"
                    aria-current="page"
                >
                    {{ crumb.label }}
                </span>
            </template>
        </template>
    </nav>
</template>

<style>
/*
import Breadcrumb from "@/Shared/Breadcrumb.vue";
<Breadcrumb />
*/
</style>
