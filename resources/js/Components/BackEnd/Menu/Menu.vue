<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";

const emit = defineEmits(["navigate"]);

/* ---------- SEARCH ---------- */
const search = ref("");

/* ---------- MENU DATA ---------- */
const menu = ref([
    {
        title: "Dashboard",
        route: "admin.dashboard",
        icon: "fa-solid fa-gauge-high",
    },
    {
        title: "Vendors",
        route: "admin.vendors.index",
        icon: "fa-solid fa-users",
    },
    {
        title: "Categories",
        route: "admin.categories.index",
        icon: "fa-solid fa-layer-group",
    },
    {
        title: "Brands",
        route: "admin.brands.index",
        icon: "fa-brands fa-square-font-awesome-stroke",
    },
    {
        title: "Setting",
        icon: "fa-solid fa-gear",
        children: [
            {
                title: "Create Permission",
                route: "admin.permissions.index",
                icon: "fa-solid fa-unlock",
            },
            {
                title: "Create Role",
                route: "admin.roles.index",
                icon: "fa-regular fa-user",
            },
            {
                title: "Create User",
                route: "admin.users.index",
                icon: "fa-solid fa-users",
            },
            {
                title: "Site Setting",
                route: "admin.sitesetting",
                icon: "fa-solid fa-gear",
            },
        ],
    },
]);

/* ---------- DROPDOWN STATE ---------- */
const openDropdowns = ref({});

/* ---------- HELPERS ---------- */
function isActive(routeName) {
    return route().current(routeName);
}

function hasActiveChild(item) {
    if (!item.children) return false;
    return item.children.some((c) => route().current(c.route));
}

/* ---------- INIT (auto-open active dropdown) ---------- */
onMounted(() => {
    menu.value.forEach((item, index) => {
        openDropdowns.value[index] = item.children
            ? hasActiveChild(item)
            : false;
    });
});

/* ---------- FILTER ---------- */
const filteredMenu = computed(() => {
    if (!search.value) return menu.value;

    const keyword = search.value.toLowerCase();

    return menu.value
        .map((item, index) => {
            if (!item.children) {
                return item.title.toLowerCase().includes(keyword) ? item : null;
            }
            const children = item.children.filter((c) =>
                c.title.toLowerCase().includes(keyword),
            );
            if (children.length) {
                openDropdowns.value[index] = true;
                return { ...item, children };
            }
            openDropdowns.value[index] = false;
            return null;
        })
        .filter(Boolean);
});

/* ---------- TOGGLE ---------- */
function toggleDropdown(index) {
    openDropdowns.value[index] = !openDropdowns.value[index];
}

/* ---------- HIGHLIGHT ---------- */
function highlight(text) {
    if (!search.value) return text;
    const escaped = search.value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    const regex = new RegExp(`(${escaped})`, "gi");
    return text.replace(
        regex,
        `<span class="bg-yellow-400 text-black px-1 rounded">$1</span>`,
    );
}

/* ---------- NAVIGATE (auto-close on mobile) ---------- */
function handleNavigate() {
    emit("navigate");
}
</script>

<template>
    <div class="sidebar h-full flex flex-col">
        <!-- SEARCH -->
        <div class="p-4 border-b border-indigo-800">
            <div class="relative">
                <i
                    class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-indigo-300 text-sm"
                ></i>
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search menu..."
                    class="w-full pl-9 pr-3 py-2 rounded-lg bg-indigo-800/60 text-white placeholder-indigo-300 text-sm border border-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent transition"
                />
                <button
                    v-if="search"
                    @click="search = ''"
                    type="button"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-indigo-300 hover:text-white"
                    aria-label="Clear search"
                >
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
        </div>

        <!-- MENU LIST -->
        <nav class="flex-1 overflow-y-auto p-3" aria-label="Main navigation">
            <ul class="space-y-1">
                <template
                    v-for="(item, index) in filteredMenu"
                    :key="item.title || index"
                >
                    <!-- SINGLE ITEM -->
                    <li v-if="!item.children">
                        <Link
                            :href="route(item.route)"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                            :class="
                                isActive(item.route)
                                    ? 'bg-indigo-600 text-white shadow-md'
                                    : 'text-indigo-100 hover:bg-indigo-800 hover:text-white'
                            "
                            @click="handleNavigate"
                        >
                            <i
                                :class="item.icon"
                                class="w-5 text-center text-base"
                            ></i>
                            <span v-html="highlight(item.title)"></span>
                        </Link>
                    </li>

                    <!-- DROPDOWN -->
                    <li v-else>
                        <button
                            @click="toggleDropdown(index)"
                            type="button"
                            class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors"
                            :class="
                                openDropdowns[index] || hasActiveChild(item)
                                    ? 'bg-indigo-700 text-white'
                                    : 'text-indigo-100 hover:bg-indigo-800 hover:text-white'
                            "
                            :aria-expanded="!!openDropdowns[index]"
                        >
                            <div class="flex items-center gap-3">
                                <i
                                    :class="item.icon"
                                    class="w-5 text-center text-base"
                                ></i>
                                <span v-html="highlight(item.title)"></span>
                            </div>
                            <i
                                class="fa-solid fa-chevron-down text-xs transition-transform duration-200"
                                :class="
                                    openDropdowns[index] ? 'rotate-180' : ''
                                "
                            ></i>
                        </button>

                        <!-- CHILDREN -->
                        <transition
                            enter-active-class="transition-all duration-200 ease-out"
                            enter-from-class="opacity-0 max-h-0"
                            enter-to-class="opacity-100 max-h-96"
                            leave-active-class="transition-all duration-150 ease-in"
                            leave-from-class="opacity-100 max-h-96"
                            leave-to-class="opacity-0 max-h-0"
                        >
                            <ul
                                v-show="openDropdowns[index]"
                                class="ml-4 mt-1 pl-1 border-l border-indigo-700 space-y-1 overflow-hidden"
                            >
                                <li
                                    v-for="child in item.children"
                                    :key="child.route"
                                >
                                    <Link
                                        :href="route(child.route)"
                                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                                        :class="
                                            isActive(child.route)
                                                ? 'bg-indigo-600 text-white shadow-md'
                                                : 'text-indigo-200 hover:bg-indigo-800 hover:text-white'
                                        "
                                        @click="handleNavigate"
                                    >
                                        <i
                                            :class="child.icon"
                                            class="w-4 text-center text-sm"
                                        ></i>
                                        <span
                                            v-html="highlight(child.title)"
                                        ></span>
                                    </Link>
                                </li>
                            </ul>
                        </transition>
                    </li>
                </template>

                <!-- EMPTY STATE -->
                <li
                    v-if="!filteredMenu.length"
                    class="text-center text-indigo-300 text-sm py-6"
                >
                    <i
                        class="fa-solid fa-magnifying-glass text-2xl mb-2 block"
                    ></i>
                    No menu found
                </li>
            </ul>
        </nav>

        <!-- FOOTER BRANDING -->
        <div
            class="p-4 border-t border-indigo-800 text-center text-indigo-300 text-xs"
        >
            <p>Bogura Agroo Admin</p>
            <p class="text-indigo-400 text-[11px] mt-1">v1.0</p>
        </div>
    </div>
</template>

<style scoped>
/* Custom slim scrollbar inside the menu */
nav::-webkit-scrollbar {
    width: 6px;
}
nav::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 3px;
}
nav::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.35);
}
nav::-webkit-scrollbar-track {
    background: transparent;
}
</style>
