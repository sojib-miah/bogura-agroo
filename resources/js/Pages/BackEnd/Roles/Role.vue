<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { route } from "ziggy-js";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import Pagination from "@/Shared/Pagination.vue";
import TextInput from "@/Shared/TextInput.vue";

const props = defineProps({
    roles: Object,
    permissions: Array,
});

const form = useForm({
    id: null,
    name: "",
    permissions: [],
});

const isEdit = () => form.id !== null;

/* ---------- FILTER ---------- */
const search = ref("");

const filteredRoles = computed(() => {
    let list = [...(props.roles.data || [])];
    if (search.value.trim()) {
        const q = search.value.trim().toLowerCase();
        list = list.filter((r) => r.name.toLowerCase().includes(q));
    }
    return list;
});

const hasFilter = computed(() => search.value.trim() !== "");
function clearFilters() {
    search.value = "";
}

/* ---------- SUBMIT ---------- */
function submit() {
    if (isEdit()) {
        form.put(route("admin.roles.update", form.id), {
            onSuccess: resetForm,
        });
    } else {
        form.post(route("admin.roles.store"), {
            onSuccess: resetForm,
        });
    }
}

/* ---------- EDIT ---------- */
function editRole(role) {
    form.id = role.id;
    form.name = role.name;
    form.permissions = role.permissions.map((p) => p.name);
}

/* ---------- DELETE ---------- */
function deleteRole(id) {
    if (confirm("Delete this role?")) {
        form.delete(route("admin.roles.destroy", id), {
            onSuccess: resetForm,
        });
    }
}

/* ---------- RESET ---------- */
function resetForm() {
    form.reset();
    form.id = null;
}

/* ---------- GROUP PERMISSIONS ---------- */
const groupedPermissions = computed(() => {
    const groups = {};
    props.permissions.forEach((permission) => {
        const group = permission.name.split(" ")[1] || "other";
        if (!groups[group]) groups[group] = [];
        groups[group].push(permission);
    });
    return groups;
});

/* ---------- SELECT ALL (global) ---------- */
const allPermissionNames = computed(() => props.permissions.map((p) => p.name));

const allSelected = computed(
    () =>
        allPermissionNames.value.length > 0 &&
        allPermissionNames.value.every((n) => form.permissions.includes(n)),
);

const someSelected = computed(
    () => form.permissions.length > 0 && !allSelected.value,
);

function toggleAllPermissions(e) {
    form.permissions = e.target.checked ? [...allPermissionNames.value] : [];
}

/* ---------- GROUP SELECT ---------- */
function toggleGroup(groupPermissions) {
    const names = groupPermissions.map((p) => p.name);
    const allInGroup = names.every((n) => form.permissions.includes(n));

    if (allInGroup) {
        form.permissions = form.permissions.filter((p) => !names.includes(p));
    } else {
        form.permissions = [...new Set([...form.permissions, ...names])];
    }
}

function isGroupChecked(groupPermissions) {
    return groupPermissions.every((p) => form.permissions.includes(p.name));
}

function isGroupIndeterminate(groupPermissions) {
    const names = groupPermissions.map((p) => p.name);
    const selected = names.filter((n) => form.permissions.includes(n));
    return selected.length > 0 && selected.length < names.length;
}

/* ---------- COUNT HELPERS ---------- */
function countGroupSelected(groupPermissions) {
    return groupPermissions.filter((p) => form.permissions.includes(p.name))
        .length;
}
</script>

<template>
    <Head title="Role Management" />

    <FlashMessage
        v-if="$page.props.flash?.status"
        :message="$page.props.flash.status"
        type="success"
    />

    <Layout>
        <Breadcrumb />

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
            <!-- LEFT: ROLE LIST -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
            >
                <!-- Header -->
                <div
                    class="flex items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-gray-200 dark:border-gray-700"
                >
                    <h2
                        class="text-lg sm:text-xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2"
                    >
                        <i
                            class="fa-solid fa-user-shield text-indigo-600 dark:text-indigo-400"
                        ></i>
                        Roles
                    </h2>
                    <span
                        class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300"
                    >
                        {{ filteredRoles.length }} /
                        {{ roles.total ?? roles.data.length }}
                    </span>
                </div>

                <!-- Filter bar -->
                <div
                    class="px-5 sm:px-6 py-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/20"
                >
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <i
                                class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"
                            ></i>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Search roles..."
                                class="w-full pl-9 pr-9 py-2 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm text-gray-700 dark:text-gray-100 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                            />
                            <button
                                v-if="search"
                                @click="clearFilters"
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                aria-label="Clear search"
                            >
                                <i class="fa-solid fa-xmark text-sm"></i>
                            </button>
                        </div>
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
                                    class="px-4 py-3 text-left font-semibold w-14"
                                >
                                    #
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Name
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Permissions
                                </th>
                                <th
                                    class="px-4 py-3 text-center font-semibold w-28"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-gray-100 dark:divide-gray-700"
                        >
                            <tr
                                v-for="(role, index) in filteredRoles"
                                :key="role.id"
                                class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors"
                            >
                                <td
                                    class="px-4 py-3 text-gray-500 dark:text-gray-400 font-medium"
                                >
                                    {{ index + 1 }}
                                </td>
                                <td
                                    class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100 whitespace-nowrap"
                                >
                                    {{ role.name }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1 max-w-md">
                                        <span
                                            v-for="p in role.permissions"
                                            :key="p.id"
                                            class="inline-block bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 px-2 py-0.5 rounded text-xs font-medium"
                                        >
                                            {{ p.name }}
                                        </span>
                                        <span
                                            v-if="!role.permissions.length"
                                            class="text-xs text-gray-400 dark:text-gray-500 italic"
                                        >
                                            No permissions
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center justify-center gap-2"
                                    >
                                        <button
                                            @click="editRole(role)"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg bg-yellow-100 text-yellow-700 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300 dark:hover:bg-yellow-900/60 transition active:scale-95"
                                            aria-label="Edit role"
                                            title="Edit"
                                        >
                                            <i
                                                class="fa-solid fa-pen text-sm"
                                            ></i>
                                        </button>
                                        <button
                                            @click="deleteRole(role.id)"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 dark:hover:bg-red-900/60 transition active:scale-95"
                                            aria-label="Delete role"
                                            title="Delete"
                                        >
                                            <i
                                                class="fa-solid fa-trash text-sm"
                                            ></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty: no data -->
                            <tr v-if="!roles.data.length">
                                <td
                                    colspan="4"
                                    class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                                >
                                    <i
                                        class="fa-solid fa-inbox text-3xl mb-2 block"
                                    ></i>
                                    No roles found.
                                </td>
                            </tr>

                            <!-- Empty: filter no match -->
                            <tr
                                v-else-if="
                                    roles.data.length && !filteredRoles.length
                                "
                            >
                                <td
                                    colspan="4"
                                    class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                                >
                                    <i
                                        class="fa-solid fa-magnifying-glass text-3xl mb-2 block"
                                    ></i>
                                    No roles match your search.
                                    <button
                                        @click="clearFilters"
                                        class="block mx-auto mt-2 text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline"
                                    >
                                        Clear search
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="roles.links?.length && !hasFilter"
                    class="px-5 sm:px-6 py-4 border-t border-gray-200 dark:border-gray-700"
                >
                    <Pagination :links="roles.links" />
                </div>
            </div>

            <!-- RIGHT: FORM -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden h-fit"
            >
                <!-- Header -->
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
                        {{ isEdit() ? "Edit Role" : "Create Role" }}
                    </h2>
                </div>

                <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-5">
                    <!-- Role name -->
                    <TextInput
                        label="Role Name"
                        v-model="form.name"
                        :error="form.errors.name"
                        placeholder="e.g. admin, manager"
                        @input="form.errors.name = null"
                    />

                    <!-- Permissions section -->
                    <div>
                        <div
                            class="flex items-center justify-between gap-3 mb-3"
                        >
                            <label
                                class="text-sm font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2"
                            >
                                <i
                                    class="fa-solid fa-key text-indigo-500 dark:text-indigo-400"
                                ></i>
                                Permissions
                            </label>
                            <span
                                class="text-xs font-medium px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300"
                            >
                                {{ form.permissions.length }} /
                                {{ permissions.length }} selected
                            </span>
                        </div>

                        <!-- Select all -->
                        <label
                            class="flex items-center gap-2 px-3 py-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-100 dark:border-indigo-800 mb-3 cursor-pointer select-none"
                        >
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                :indeterminate.prop="someSelected"
                                @change="toggleAllPermissions"
                                class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                            />
                            <span
                                class="text-sm font-semibold text-indigo-700 dark:text-indigo-300"
                            >
                                Select All Permissions
                            </span>
                        </label>

                        <!-- Groups -->
                        <div
                            class="space-y-3 max-h-96 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-gray-50/50 dark:bg-gray-700/20"
                        >
                            <div
                                v-for="(
                                    groupPermissions, groupName
                                ) in groupedPermissions"
                                :key="groupName"
                                class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-white dark:bg-gray-800"
                            >
                                <!-- Group header -->
                                <label
                                    class="flex items-center justify-between gap-2 mb-2 cursor-pointer select-none"
                                >
                                    <div class="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            :checked="
                                                isGroupChecked(groupPermissions)
                                            "
                                            :indeterminate.prop="
                                                isGroupIndeterminate(
                                                    groupPermissions,
                                                )
                                            "
                                            @change="
                                                toggleGroup(groupPermissions)
                                            "
                                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        <span
                                            class="font-semibold capitalize text-gray-800 dark:text-gray-100 text-sm"
                                        >
                                            {{ groupName }}
                                        </span>
                                    </div>
                                    <span
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            countGroupSelected(groupPermissions)
                                        }}
                                        / {{ groupPermissions.length }}
                                    </span>
                                </label>

                                <!-- Children -->
                                <div
                                    class="grid grid-cols-1 sm:grid-cols-2 gap-2 pl-6"
                                >
                                    <label
                                        v-for="permission in groupPermissions"
                                        :key="permission.id"
                                        class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none"
                                    >
                                        <input
                                            type="checkbox"
                                            :value="permission.name"
                                            v-model="form.permissions"
                                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        <span class="truncate">
                                            {{ permission.name }}
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <!-- Empty state for no permissions -->
                            <p
                                v-if="!permissions.length"
                                class="text-center text-sm text-gray-400 dark:text-gray-500 py-4"
                            >
                                No permissions available.
                            </p>
                        </div>

                        <p
                            v-if="form.errors.permissions"
                            class="text-red-600 dark:text-red-400 text-sm mt-2"
                        >
                            {{ form.errors.permissions }}
                        </p>
                    </div>

                    <!-- Actions -->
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
