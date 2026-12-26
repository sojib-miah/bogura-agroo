<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import { ref, computed } from "vue";
import HeaderSearch from "./HeaderSearch.vue";
import HeaderNav from "./HeaderNav.vue";

const page = usePage();
const auth = computed(() => page.props.auth || {});
const site = computed(() => page.props.site || {});

const mobileMenuOpen = ref(false);

function closeMobile() {
    mobileMenuOpen.value = false;
}
</script>

<template>
    <header
        class="sticky top-0 z-50 w-full bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shadow-sm"
    >
        <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4 py-3">
                <div class="flex items-center gap-2">
                    <button
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="md:hidden h-10 w-10 flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200"
                        aria-label="Menu"
                    >
                        <i
                            class="fa-solid text-lg"
                            :class="mobileMenuOpen ? 'fa-xmark' : 'fa-bars'"
                        ></i>
                    </button>

                    <Link
                        :href="route('home')"
                        class="flex items-center shrink-0"
                    >
                        <img
                            v-if="site.logo"
                            :src="`/storage/${site.logo}`"
                            alt="Logo"
                            class="h-9 sm:h-10 w-auto"
                        />
                        <span
                            v-else
                            class="text-lg sm:text-xl font-extrabold text-indigo-600 dark:text-indigo-400"
                            >Bogura Agroo</span
                        >
                    </Link>
                </div>

                <div class="hidden md:flex flex-1 max-w-2xl">
                    <HeaderSearch />
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        :href="route('home')"
                        class="h-10 w-10 inline-flex items-center justify-center rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 relative"
                        aria-label="Cart"
                    >
                        <i class="fa-solid fa-cart-shopping"></i>
                    </Link>

                    <template v-if="auth.user">
                        <!-- vendor.dashboard -->
                        <Link
                            :href="route('home')"
                            class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700"
                        >
                            <i class="fa-solid fa-gauge"></i>
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700"
                        >
                            <i class="fa-solid fa-right-to-bracket"></i> Login
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition"
                        >
                            <i class="fa-solid fa-user-plus"></i>
                            <span class="hidden sm:inline">Register</span>
                        </Link>
                    </template>
                </div>
            </div>

            <!-- Desktop nav -->
            <HeaderNav class="hidden md:flex" />

            <!-- Mobile menu -->
            <div
                v-show="mobileMenuOpen"
                class="md:hidden border-t border-gray-200 dark:border-gray-700 py-3 space-y-2"
            >
                <HeaderSearch />
                <HeaderNav @click="closeMobile" class="flex flex-col" />
            </div>
        </div>
    </header>
</template>
