<script setup>
import { ref, onMounted, onUnmounted, provide } from "vue";
import Footer from "../Footer/Footer.vue";
import Header from "../Header/Header.vue";
import Menu from "../Menu/Menu.vue";

/* Sidebar state */
const sidebarOpen = ref(false);
const toggleSidebar = () => (sidebarOpen.value = !sidebarOpen.value);
const closeSidebar = () => (sidebarOpen.value = false);

/* ESC closes sidebar */
function handleKeydown(e) {
    if (e.key === "Escape") closeSidebar();
}

/* Lock body scroll when sidebar open (mobile) */
function lockScroll(lock) {
    document.body.style.overflow = lock ? "hidden" : "";
}

onMounted(() => {
    document.addEventListener("keydown", handleKeydown);
    lockScroll(sidebarOpen.value);
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleKeydown);
    lockScroll(false);
});

/* Watch sidebar open/close to lock body scroll */
import { watch } from "vue";
watch(sidebarOpen, (val) => lockScroll(val));
</script>

<template>
    <div class="min-h-screen flex flex-col bg-gray-100 dark:bg-gray-900">
        <!-- HEADER -->
        <Header @toggle-sidebar="toggleSidebar" :sidebar-open="sidebarOpen" />

        <!-- BODY -->
        <div class="flex flex-1 relative">
            <!-- Mobile backdrop -->
            <transition
                enter-active-class="transition-opacity duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="sidebarOpen"
                    @click="closeSidebar"
                    class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm md:hidden"
                    aria-hidden="true"
                ></div>
            </transition>

            <!-- SIDEBAR -->
            <aside
                class="fixed md:sticky top-0 md:top-[68px] left-0 z-40 h-screen md:h-[calc(100vh-68px)] w-72 md:w-64 shrink-0 bg-indigo-900 text-white overflow-y-auto shadow-xl transition-transform duration-300 ease-in-out md:translate-x-0"
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                aria-label="Sidebar navigation"
            >
                <Menu @navigate="closeSidebar" />
            </aside>

            <!-- MAIN -->
            <main class="flex-1 min-w-0 w-full">
                <div class="p-4 sm:p-5 lg:p-6 max-w-screen-2xl mx-auto">
                    <slot></slot>
                </div>
            </main>
        </div>

        <!-- FOOTER -->
        <Footer />
    </div>
</template>

<style scoped>
/* Custom slim scrollbar for sidebar */
aside::-webkit-scrollbar {
    width: 6px;
}
aside::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.25);
    border-radius: 3px;
}
aside::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.4);
}
aside::-webkit-scrollbar-track {
    background: transparent;
}
</style>
