<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { route } from "ziggy-js";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import Pagination from "@/Shared/Pagination.vue";
import TextInput from "@/Shared/TextInput.vue";

const props = defineProps({
    permissions: Object,
});

const form = useForm({
    id: null,
    name: "",
});

const isEdit = () => form.id !== null;

/* ---------- FILTER / SEARCH ---------- */
const search = ref("");
const sortBy = ref("latest"); // latest | name_asc | name_desc

const filteredPermissions = computed(() => {
    let list = [...(props.permissions.data || [])];

    // Search
    if (search.value.trim()) {
        const q = search.value.trim().toLowerCase();
        list = list.filter((p) => p.name.toLowerCase().includes(q));
    }

    // Sort
    if (sortBy.value === "name_asc") {
        list.sort((a, b) => a.name.localeCompare(b.name));
    } else if (sortBy.value === "name_desc") {
        list.sort((a, b) => b.name.localeCompare(a.name));
    }
    // "latest" keeps server order (already latest)

    return list;
});

const hasFilter = computed(
    () => search.value.trim() !== "" || sortBy.value !== "latest",
);

function clearFilters() {
    search.value = "";
    sortBy.value = "latest";
}

/* ---------- SUBMIT ---------- */
function submit() {
    if (isEdit()) {
        form.put(route("admin.permissions.update", form.id), {
            onSuccess: resetForm,
        });
    } else {
        form.post(route("admin.permissions.store"), {
            onSuccess: resetForm,
        });
    }
}

/* ---------- EDIT ---------- */
function editPermission(permission) {
    form.id = permission.id;
    form.name = permission.name;
}

/* ---------- DELETE ---------- */
function deletePermission(id) {
    if (confirm("Delete this permission?")) {
        form.delete(route("admin.permissions.destroy", id), {
            onSuccess: resetForm,
        });
    }
}

/* ---------- RESET ---------- */
function resetForm() {
    form.reset();
    form.id = null;
}
</script>

<template>
    <Head title="Permission Management" />

    <FlashMessage
        v-if="$page.props.flash?.status"
        :message="$page.props.flash.status"
        type="success"
    />

    <Layout>
        <Breadcrumb />

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
            <!-- LEFT: PERMISSION LIST -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
            >
                <!-- Card header -->
                <div
                    class="flex items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-gray-200 dark:border-gray-700"
                >
                    <h2
                        class="text-lg sm:text-xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2"
                    >
                        <i
                            class="fa-solid fa-key text-indigo-600 dark:text-indigo-400"
                        ></i>
                        Permissions
                    </h2>
                    <span
                        class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300"
                    >
                        {{ filteredPermissions.length }} /
                        {{ permissions.total ?? permissions.data.length }}
                    </span>
                </div>

                <!-- FILTER BAR -->
                <div
                    class="px-5 sm:px-6 py-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/20"
                >
                    <div class="flex flex-col sm:flex-row gap-2">
                        <!-- Search -->
                        <div class="relative flex-1">
                            <i
                                class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"
                            ></i>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search permissions..."
                                class="w-full pl-9 pr-9 py-2 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm text-gray-700 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                            />
                            <button
                                v-if="search"
                                @click="search = ''"
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                aria-label="Clear search"
                            >
                                <i class="fa-solid fa-xmark text-sm"></i>
                            </button>
                        </div>

                        <!-- Sort -->
                        <select
                            v-model="sortBy"
                            class="py-2 px-3 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm text-gray-700 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition sm:w-40"
                            aria-label="Sort permissions"
                        >
                            <option value="latest">Latest</option>
                            <option value="name_asc">Name (A–Z)</option>
                            <option value="name_desc">Name (Z–A)</option>
                        </select>

                        <!-- Clear -->
                        <button
                            v-if="hasFilter"
                            @click="clearFilters"
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition"
                        >
                            <i
                                class="fa-solid fa-filter-circle-xmark text-xs"
                            ></i>
                            Clear
                        </button>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead
                            class="bg-gray-50 dark:bg-gray-700/50 text-gray-600 dark:text-gray-300"
                        >
                            <tr>
                                <th
                                    class="px-4 py-3 text-left font-semibold w-16"
                                >
                                    #
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Name
                                </th>
                                <th
                                    class="px-4 py-3 text-center font-semibold w-32"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-gray-100 dark:divide-gray-700"
                        >
                            <tr
                                v-for="(
                                    permission, index
                                ) in filteredPermissions"
                                :key="permission.id"
                                class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors"
                            >
                                <td
                                    class="px-4 py-3 text-gray-500 dark:text-gray-400 font-medium"
                                >
                                    {{ index + 1 }}
                                </td>
                                <td
                                    class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100"
                                >
                                    {{ permission.name }}
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center justify-center gap-2"
                                    >
                                        <button
                                            @click="editPermission(permission)"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg bg-yellow-100 text-yellow-700 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300 dark:hover:bg-yellow-900/60 transition active:scale-95"
                                            aria-label="Edit permission"
                                            title="Edit"
                                        >
                                            <i
                                                class="fa-solid fa-pen text-sm"
                                            ></i>
                                        </button>
                                        <button
                                            @click="
                                                deletePermission(permission.id)
                                            "
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 dark:hover:bg-red-900/60 transition active:scale-95"
                                            aria-label="Delete permission"
                                            title="Delete"
                                        >
                                            <i
                                                class="fa-solid fa-trash text-sm"
                                            ></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty state: no data at all -->
                            <tr v-if="!permissions.data.length">
                                <td
                                    colspan="3"
                                    class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                                >
                                    <i
                                        class="fa-solid fa-inbox text-3xl mb-2 block"
                                    ></i>
                                    No permissions found.
                                </td>
                            </tr>

                            <!-- Empty state: filter no match -->
                            <tr
                                v-else-if="
                                    permissions.data.length &&
                                    !filteredPermissions.length
                                "
                            >
                                <td
                                    colspan="3"
                                    class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                                >
                                    <i
                                        class="fa-solid fa-magnifying-glass text-3xl mb-2 block"
                                    ></i>
                                    No permissions match your filter.
                                    <button
                                        @click="clearFilters"
                                        class="block mx-auto mt-2 text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline"
                                    >
                                        Clear filters
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination (only when not filtering client-side) -->
                <div
                    v-if="
                        permissions.links?.length &&
                        !search.trim() &&
                        sortBy === 'latest'
                    "
                    class="px-5 sm:px-6 py-4 border-t border-gray-200 dark:border-gray-700"
                >
                    <Pagination :links="permissions.links" />
                </div>
            </div>

            <!-- RIGHT: FORM -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden h-fit"
            >
                <div
                    class="flex items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-gray-200 dark:border-gray-700"
                >
                    <h2
                        class="text-lg sm:text-xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2"
                    >
                        <i
                            class="fa-solid"
                            :class="
                                isEdit()
                                    ? 'fa-pen-to-square text-yellow-600 dark:text-yellow-400'
                                    : 'fa-plus text-indigo-600 dark:text-indigo-400'
                            "
                        ></i>
                        {{ isEdit() ? "Edit Permission" : "Create Permission" }}
                    </h2>
                </div>

                <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-4">
                    <TextInput
                        label="Permission Name"
                        v-model="form.name"
                        :error="form.errors.name"
                        placeholder="e.g. users.create"
                    />

                    <div class="flex flex-wrap gap-2 pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white shadow-sm transition active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed"
                            :class="
                                isEdit()
                                    ? 'bg-yellow-500 hover:bg-yellow-600'
                                    : 'bg-indigo-600 hover:bg-indigo-700'
                            "
                            :disabled="form.processing"
                        >
                            <i
                                class="fa-solid"
                                :class="
                                    form.processing
                                        ? 'fa-spinner fa-spin'
                                        : isEdit()
                                          ? 'fa-check'
                                          : 'fa-plus'
                                "
                            ></i>
                            {{
                                form.processing
                                    ? "Saving..."
                                    : isEdit()
                                      ? "Update"
                                      : "Create"
                            }}
                        </button>

                        <button
                            v-if="isEdit()"
                            type="button"
                            @click="resetForm"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition active:scale-[0.98]"
                        >
                            <i class="fa-solid fa-xmark"></i>
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Layout>
</template>

<style scoped></style>
