<script setup>
import { ref, watch, onUnmounted, onMounted } from "vue";

const props = defineProps({
    modelValue: { type: String, default: "" },
    placeholder: { type: String, default: "Search…" },
    debounce: { type: Number, default: 300 },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue", "search", "reset"]);

const keyword = ref(props.modelValue || "");
let debounceTimer = null;

/* ---------- Sync from parent ---------- */
watch(
    () => props.modelValue,
    (val) => {
        if ((val || "") !== keyword.value) {
            keyword.value = val || "";
        }
    },
);

/* ---------- Debounced emit ---------- */
watch(keyword, (val) => {
    emit("update:modelValue", val);

    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        emit("search", val);
    }, props.debounce);
});

onUnmounted(() => {
    if (debounceTimer) clearTimeout(debounceTimer);
});

/* ---------- Clear ---------- */
function clear() {
    keyword.value = "";
}

/* ---------- Reset ---------- */
function reset() {
    keyword.value = "";
    emit("reset");
}

// keyboard shortcut
const inputRef = ref(null);

function handleKeydown(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === "k") {
        e.preventDefault();
        inputRef.value?.focus();
    }
}

onMounted(() => {
    window.addEventListener("keydown", handleKeydown);
});
onUnmounted(() => {
    window.removeEventListener("keydown", handleKeydown);
});
</script>

<template>
    <div class="w-full flex flex-col sm:flex-row sm:items-center gap-3">
        <!-- Search input wrapper -->
        <div class="relative flex-1 min-w-0">
            <!-- Left icon (search or spinner) -->
            <div
                class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none"
            >
                <i
                    v-if="!loading"
                    class="fa-solid fa-magnifying-glass text-gray-400 dark:text-gray-500 text-sm"
                ></i>
                <i
                    v-else
                    class="fa-solid fa-spinner fa-spin text-indigo-500 dark:text-indigo-400 text-sm"
                ></i>
            </div>

            <!-- Input -->
            <input
                type="search"
                v-model="keyword"
                :placeholder="placeholder"
                :aria-label="placeholder"
                class="w-full pl-10 pr-10 py-2.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 font-robo text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all duration-200 [&::-webkit-search-cancel-button]:hidden"
            />

            <!-- Clear button (when there is text) -->
            <button
                v-if="keyword"
                type="button"
                @click="clear"
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition-colors"
                aria-label="Clear search"
                title="Clear"
            >
                <i class="fa-solid fa-circle-xmark text-sm"></i>
            </button>
        </div>

        <!-- Filters + Reset -->
        <div class="flex items-center gap-2 shrink-0">
            <slot name="filters" />

            <button
                type="button"
                @click="reset"
                class="inline-flex items-center justify-center gap-1.5 h-10 px-3 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-indigo-600 dark:hover:text-indigo-400 text-sm font-medium transition active:scale-95"
                aria-label="Reset filters"
                title="Reset"
            >
                <i class="fa-solid fa-rotate-right text-sm"></i>
                <span class="hidden sm:inline">Reset</span>
            </button>
        </div>
    </div>
</template>

<style scoped>
input[type="search"]::-webkit-search-cancel-button {
    -webkit-appearance: none;
    appearance: none;
}

/*
import SearchFilter from "@/Shared/SearchFilter.vue";
<SearchFilter
    v-model="search"
    placeholder="Search Users..."
    @search="fetchUsers"
    @reset="resetSearch"
/>

<SearchFilter
    v-model="search"
    placeholder="Search users..."
    :debounce="300"
    :loading="isLoading"
    @search="fetchUsers"
    @reset="resetSearch"
>
    <template #filters>
        <select v-model="roleFilter" class="form-select w-32">
            <option value="">All Roles</option>
            <option value="admin">Admin</option>
        </select>
    </template>
</SearchFilter>
*/
</style>
