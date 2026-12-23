<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { ref, onMounted, onUnmounted, computed } from "vue";
import { route } from "ziggy-js";

const emit = defineEmits(["toggle-sidebar"]);
const props = defineProps({
    auth: Object,
    sidebarOpen: { type: Boolean, default: false },
});

const open = ref(false);

/* ---------- Dropdown ---------- */
function toggleMenu() {
    open.value = !open.value;
}
function handleClickOutside(e) {
    if (!e.target.closest(".profile-dropdown")) open.value = false;
}

/* ---------- Theme ---------- */
const isDark = ref(false);
function applyTheme() {
    document.documentElement.classList.toggle("dark", isDark.value);
    localStorage.setItem("theme", isDark.value ? "dark" : "light");
}
function toggleTheme() {
    isDark.value = !isDark.value;
    applyTheme();
}

/* ---------- Lifecycle ---------- */
onMounted(() => {
    document.addEventListener("click", handleClickOutside);
    isDark.value = localStorage.getItem("theme") === "dark";
    applyTheme();
});
onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
});

/* ---------- Auth / Page ---------- */
const page = usePage();
const auth = props.auth || page.props.auth || {};

const userInitial = computed(() => {
    const name = auth.user?.name?.trim();
    return name ? name.charAt(0).toUpperCase() : "?";
});
const logoUrl = computed(() => {
    const logo = page.props.site?.logo;
    return logo ? `/storage/${logo}` : null;
});
const userImageUrl = computed(() => {
    const img = auth.user?.image;
    return img ? `/storage/${img}` : null;
});
</script>

<template>
    <header
        class="sticky top-0 z-50 w-full bg-indigo-800 border-b border-indigo-700 shadow-lg"
    >
        <div
            class="mx-auto max-w-screen-2xl px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-3"
        >
            <!-- LEFT: hamburger (mobile) + logo -->
            <div class="flex items-center gap-2 sm:gap-3">
                <button
                    @click="emit('toggle-sidebar')"
                    type="button"
                    class="md:hidden h-10 w-10 flex items-center justify-center text-white rounded-lg hover:bg-white/10 active:scale-95 transition"
                    :aria-label="sidebarOpen ? 'Close menu' : 'Open menu'"
                    :aria-expanded="sidebarOpen"
                >
                    <i
                        class="fa-solid text-xl"
                        :class="sidebarOpen ? 'fa-xmark' : 'fa-bars'"
                    ></i>
                </button>

                <Link
                    :href="route('admin.dashboard')"
                    class="flex items-center shrink-0 focus:outline-none focus:ring-2 focus:ring-white/60 rounded-md"
                    aria-label="Go to admin dashboard"
                >
                    <img
                        v-if="logoUrl"
                        :src="logoUrl"
                        alt="Admin logo"
                        class="h-9 sm:h-12 w-auto object-contain"
                    />
                    <span
                        v-else
                        class="text-white font-bold text-base sm:text-xl tracking-tight"
                    >
                        Bogura Agroo
                    </span>
                </Link>
            </div>

            <!-- RIGHT: desktop controls -->
            <div class="hidden md:flex items-center gap-4 lg:gap-6">
                <a
                    :href="route('home')"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-slate-200 font-semibold text-sm lg:text-base underline underline-offset-4 hover:text-white transition-colors"
                >
                    Visit Site
                </a>

                <button
                    @click="toggleTheme"
                    type="button"
                    class="border rounded-full h-11 w-11 border-white/80 text-white flex items-center justify-center hover:bg-white/10 active:scale-95 transition"
                    :aria-label="
                        isDark ? 'Switch to light mode' : 'Switch to dark mode'
                    "
                >
                    <i
                        v-if="!isDark"
                        class="fa-regular fa-sun text-yellow-400 text-lg"
                    ></i>
                    <i
                        v-else
                        class="fa-regular fa-moon text-gray-200 text-lg"
                    ></i>
                </button>

                <!-- Profile dropdown -->
                <div class="relative profile-dropdown">
                    <button
                        @click="toggleMenu"
                        type="button"
                        class="flex items-center gap-3 text-white focus:outline-none focus:ring-2 focus:ring-white/60 rounded-full py-1 pl-3 pr-1 hover:bg-white/10 transition"
                        aria-haspopup="true"
                        :aria-expanded="open"
                    >
                        <span
                            class="text-sm lg:text-base font-medium max-w-[140px] truncate"
                        >
                            {{ auth.user?.name }}
                        </span>
                        <span
                            class="h-10 w-10 rounded-full flex justify-center items-center border-2 border-white/80 overflow-hidden bg-indigo-700 shrink-0"
                        >
                            <img
                                v-if="userImageUrl"
                                :src="userImageUrl"
                                alt="User avatar"
                                class="w-full h-full object-cover"
                            />
                            <span v-else class="font-bold text-white text-sm">
                                {{ userInitial }}
                            </span>
                        </span>
                    </button>

                    <transition
                        enter-active-class="transition ease-out duration-150"
                        enter-from-class="opacity-0 scale-95 -translate-y-1"
                        enter-to-class="opacity-100 scale-100 translate-y-0"
                        leave-active-class="transition ease-in duration-100"
                        leave-from-class="opacity-100 scale-100 translate-y-0"
                        leave-to-class="opacity-0 scale-95 -translate-y-1"
                    >
                        <ul
                            v-show="open"
                            class="absolute right-0 mt-3 w-52 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 shadow-xl ring-1 ring-black/5 rounded-xl overflow-hidden origin-top-right"
                        >
                            <li
                                class="px-4 py-3 border-b border-gray-100 dark:border-gray-700"
                            >
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Signed in as
                                </p>
                                <p class="text-sm font-semibold truncate">
                                    {{ auth.user?.name }}
                                </p>
                            </li>
                            <li>
                                <Link
                                    :href="route('admin.profile')"
                                    class="flex items-center gap-3 px-4 py-3 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                                    @click="toggleMenu"
                                >
                                    <i class="fa-regular fa-user w-4"></i>
                                    Profile
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="route('admin.logout')"
                                    method="post"
                                    as="button"
                                    class="flex items-center gap-3 w-full text-left px-4 py-3 text-sm font-semibold text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition"
                                    @click="toggleMenu"
                                >
                                    <i
                                        class="fa-solid fa-arrow-right-from-bracket w-4"
                                    ></i>
                                    Logout
                                </Link>
                            </li>
                        </ul>
                    </transition>
                </div>
            </div>

            <!-- RIGHT: mobile controls -->
            <div class="flex md:hidden items-center gap-2">
                <a
                    :href="route('home')"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-slate-200 font-bold text-xl hover:text-white transition-colors"
                >
                    <i class="fa-regular fa-eye"></i>
                </a>
                <button
                    @click="toggleTheme"
                    type="button"
                    class="border rounded-full h-10 w-10 border-white/80 text-white flex items-center justify-center hover:bg-white/10 active:scale-95 transition"
                    :aria-label="
                        isDark ? 'Switch to light mode' : 'Switch to dark mode'
                    "
                >
                    <i
                        v-if="!isDark"
                        class="fa-regular fa-sun text-yellow-400"
                    ></i>
                    <i v-else class="fa-regular fa-moon text-gray-200"></i>
                </button>

                <!-- Profile quick button (mobile) -->
                <div class="relative profile-dropdown">
                    <button
                        @click="toggleMenu"
                        type="button"
                        class="h-10 w-10 rounded-full overflow-hidden border-2 border-white/80 bg-indigo-700 flex items-center justify-center active:scale-95 transition"
                        aria-label="User menu"
                    >
                        <img
                            v-if="userImageUrl"
                            :src="userImageUrl"
                            alt="User avatar"
                            class="w-full h-full object-cover"
                        />
                        <span v-else class="font-bold text-white text-sm">
                            {{ userInitial }}
                        </span>
                    </button>

                    <transition
                        enter-active-class="transition ease-out duration-150"
                        enter-from-class="opacity-0 scale-95 -translate-y-1"
                        enter-to-class="opacity-100 scale-100 translate-y-0"
                        leave-active-class="transition ease-in duration-100"
                        leave-from-class="opacity-100 scale-100 translate-y-0"
                        leave-to-class="opacity-0 scale-95 -translate-y-1"
                    >
                        <ul
                            v-show="open"
                            class="absolute right-0 mt-3 w-52 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 shadow-xl ring-1 ring-black/5 rounded-xl overflow-hidden origin-top-right z-50"
                        >
                            <li
                                class="px-4 py-3 border-b border-gray-100 dark:border-gray-700"
                            >
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Signed in as
                                </p>
                                <p class="text-sm font-semibold truncate">
                                    {{ auth.user?.name }}
                                </p>
                            </li>
                            <li>
                                <Link
                                    :href="route('admin.profile')"
                                    class="flex items-center gap-3 px-4 py-3 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                                    @click="toggleMenu"
                                >
                                    <i class="fa-regular fa-user w-4"></i>
                                    Profile
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="route('admin.logout')"
                                    method="post"
                                    as="button"
                                    class="flex items-center gap-3 w-full text-left px-4 py-3 text-sm font-semibold text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition"
                                    @click="toggleMenu"
                                >
                                    <i
                                        class="fa-solid fa-arrow-right-from-bracket w-4"
                                    ></i>
                                    Logout
                                </Link>
                            </li>
                        </ul>
                    </transition>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped></style>
