<script setup>
import { ref, onMounted, onUnmounted, computed } from "vue";

const props = defineProps({
    message: { type: String, default: "" },
    type: { type: String, default: "success" },
    duration: { type: Number, default: 5000 },
});

const visible = ref(true);
let timer = null;
let progressTimer = null;

/* ---------- Auto dismiss ---------- */
onMounted(() => {
    if (props.duration > 0) {
        timer = setTimeout(() => {
            visible.value = false;
        }, props.duration);
    }
});

onUnmounted(() => {
    if (timer) clearTimeout(timer);
    if (progressTimer) clearInterval(progressTimer);
});

/* ---------- Manual dismiss ---------- */
function dismiss() {
    visible.value = false;
    if (timer) clearTimeout(timer);
}

/* ---------- Type-based styles ---------- */
const typeConfig = computed(() => {
    return (
        {
            success: {
                container:
                    "bg-green-50 text-green-800 border-green-300 dark:bg-green-900/40 dark:text-green-200 dark:border-green-700",
                icon: "fa-solid fa-circle-check text-green-600 dark:text-green-400",
                bar: "bg-green-500 dark:bg-green-400",
            },
            error: {
                container:
                    "bg-red-50 text-red-800 border-red-300 dark:bg-red-900/40 dark:text-red-200 dark:border-red-700",
                icon: "fa-solid fa-circle-exclamation text-red-600 dark:text-red-400",
                bar: "bg-red-500 dark:bg-red-400",
            },
            warning: {
                container:
                    "bg-yellow-50 text-yellow-800 border-yellow-300 dark:bg-yellow-900/40 dark:text-yellow-200 dark:border-yellow-700",
                icon: "fa-solid fa-triangle-exclamation text-yellow-600 dark:text-yellow-400",
                bar: "bg-yellow-500 dark:bg-yellow-400",
            },
            info: {
                container:
                    "bg-blue-50 text-blue-800 border-blue-300 dark:bg-blue-900/40 dark:text-blue-200 dark:border-blue-700",
                icon: "fa-solid fa-circle-info text-blue-600 dark:text-blue-400",
                bar: "bg-blue-500 dark:bg-blue-400",
            },
        }[props.type] || {
            container:
                "bg-gray-50 text-gray-800 border-gray-300 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600",
            icon: "fa-solid fa-circle-info text-gray-600 dark:text-gray-400",
            bar: "bg-gray-500 dark:bg-gray-400",
        }
    );
});
</script>

<template>
    <transition
        enter-active-class="transition ease-out duration-300"
        enter-from-class="opacity-0 translate-x-4"
        enter-to-class="opacity-100 translate-x-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100 translate-x-0"
        leave-to-class="opacity-0 translate-x-4"
    >
        <div
            v-if="visible"
            class="fixed top-4 right-4 z-[999] w-[calc(100%-2rem)] sm:w-auto sm:max-w-md flex items-start gap-3 px-4 py-3 rounded-xl shadow-lg border backdrop-blur-sm"
            :class="typeConfig.container"
            role="alert"
            aria-live="polite"
        >
            <!-- Icon -->
            <i :class="typeConfig.icon" class="text-lg mt-0.5 shrink-0"></i>

            <!-- Message -->
            <p
                class="text-sm font-medium leading-relaxed flex-1 min-w-0 break-words"
            >
                {{ message }}
            </p>

            <!-- Dismiss -->
            <button
                type="button"
                @click="dismiss"
                class="shrink-0 h-6 w-6 inline-flex items-center justify-center rounded-md hover:bg-black/10 dark:hover:bg-white/10 transition"
                aria-label="Dismiss message"
            >
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>

            <!-- Auto-dismiss progress bar -->
            <div
                v-if="duration > 0"
                class="absolute bottom-0 left-0 h-0.5 rounded-bl-xl"
                :class="typeConfig.bar"
                :style="{
                    animation: `flash-progress ${duration}ms linear forwards`,
                }"
            ></div>
        </div>
    </transition>
</template>

<style scoped>
@keyframes flash-progress {
    from {
        width: 100%;
    }
    to {
        width: 0%;
    }
}

/*
import FlashMessage from "@/Shared/FlashMessage.vue";
<FlashMessage
    v-if="$page.props.flash?.status"
    :message="$page.props.flash.status"
    type="success"
/>
<FlashMessage
    v-if="$page.props.flash?.error"
    :message="$page.props.flash.error"
    type="error"
/>
<FlashMessage
    v-if="$page.props.flash?.warning"
    :message="$page.props.flash.warning"
    type="warning"
/>
:duration="3000"

<div class="fixed top-4 right-4 z-[999] space-y-2 w-[calc(100%-2rem)] sm:w-auto sm:max-w-md">
    <FlashMessage v-if="$page.props.flash?.status" :message="$page.props.flash.status" type="success" />
    <FlashMessage v-if="$page.props.flash?.error" :message="$page.props.flash.error" type="error" />
    <FlashMessage v-if="$page.props.flash?.warning" :message="$page.props.flash.warning" type="warning" />
</div>
*/
</style>
