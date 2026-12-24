<script setup>
import { computed } from "vue";

const props = defineProps({
    status: {
        type: Number,
        required: true,
    },
    message: {
        type: String,
        default: "",
    },
});

/* ---------- TITLE ---------- */
const title = computed(() => {
    return (
        {
            401: "Unauthorized Access",
            403: "Access Forbidden",
            404: "Page Not Found",
            419: "Page Expired",
            429: "Too Many Requests",
            500: "Server Error",
            503: "Service Unavailable",
        }[props.status] || "Unknown Error"
    );
});

/* ---------- DESCRIPTION ---------- */
const description = computed(() => {
    return (
        {
            401: "You must be logged in to access this page.",
            403: "You don't have permission to view this page.",
            404: "The page you are looking for doesn't exist.",
            419: "Your session has expired. Please refresh the page.",
            429: "You are making too many requests. Try again later.",
            500: "Something went wrong on our server.",
            503: "The server is temporarily offline. Please try again later.",
        }[props.status] ||
        props.message ||
        "An unexpected error occurred."
    );
});

/* ---------- ICON per status ---------- */
const iconClass = computed(() => {
    return (
        {
            401: "fa-solid fa-user-lock",
            403: "fa-solid fa-ban",
            404: "fa-solid fa-compass",
            419: "fa-solid fa-hourglass-end",
            429: "fa-solid fa-gauge-high",
            500: "fa-solid fa-triangle-exclamation",
            503: "fa-solid fa-plug-circle-xmark",
        }[props.status] || "fa-solid fa-circle-exclamation"
    );
});

/* ---------- HOME URL ---------- */
/* Uses Laravel's url('/') if available, otherwise falls back to '/' */
const homeUrl = computed(() => {
    if (typeof window !== "undefined" && window.location) {
        return "/";
    }
    return "/";
});

/* ---------- GO BACK ---------- */
function goBack() {
    window.history.back();
}
</script>

<template>
    <div
        class="min-h-screen flex flex-col items-center justify-center bg-gradient-to-br from-gray-100 via-gray-50 to-gray-200 dark:from-gray-900 dark:via-gray-900 dark:to-black p-5 sm:p-8 text-center relative overflow-hidden"
    >
        <!-- Decorative background blobs -->
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <div
                class="absolute -top-24 -left-24 h-72 w-72 rounded-full bg-indigo-300/30 dark:bg-indigo-600/20 blur-3xl"
            ></div>
            <div
                class="absolute -bottom-24 -right-24 h-72 w-72 rounded-full bg-purple-300/30 dark:bg-purple-600/20 blur-3xl"
            ></div>
        </div>

        <!-- CONTENT -->
        <div class="relative max-w-lg w-full">
            <!-- Icon badge -->
            <div class="flex justify-center mb-6">
                <div
                    class="h-20 w-20 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center"
                >
                    <i
                        :class="iconClass"
                        class="text-indigo-600 dark:text-indigo-300 text-3xl"
                    ></i>
                </div>
            </div>

            <!-- Status code -->
            <h1
                class="text-7xl sm:text-8xl md:text-9xl font-extrabold text-indigo-600 dark:text-indigo-400 leading-none tracking-tight"
            >
                {{ status }}
            </h1>

            <!-- Title -->
            <p
                class="text-xl sm:text-2xl font-semibold text-gray-800 dark:text-gray-100 mt-4"
            >
                {{ title }}
            </p>

            <!-- Description -->
            <p
                class="text-sm sm:text-base text-gray-500 dark:text-gray-400 mt-3 mb-8 leading-relaxed"
            >
                {{ description }}
            </p>

            <!-- Actions -->
            <div
                class="flex flex-col sm:flex-row items-center justify-center gap-3"
            >
                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-sm font-semibold text-white shadow-sm bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] transition w-full sm:w-auto"
                    @click="goBack"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                    Go Back
                </button>

                <a
                    :href="homeUrl"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-sm font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 border border-indigo-100 dark:border-indigo-800 active:scale-[0.98] transition w-full sm:w-auto"
                >
                    <i class="fa-solid fa-house"></i>
                    Go to Home
                </a>
            </div>

            <!-- Helpful hint (optional) -->
            <p
                v-if="status === 500 || status === 503"
                class="text-xs text-gray-400 dark:text-gray-500 mt-8"
            >
                If the problem persists, please contact the site administrator.
            </p>
        </div>
    </div>
</template>

<style scoped></style>
