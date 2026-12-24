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
    roles: Array,
    users: Object,
});

const form = useForm({
    id: null,
    name: "",
    email: "",
    password: "",
    role: "",
});

const isEdit = () => form.id !== null;

/* ---------- FILTER ---------- */
const search = ref("");

const filteredUsers = computed(() => {
    let list = [...(props.users.data || [])];
    if (search.value.trim()) {
        const q = search.value.trim().toLowerCase();
        list = list.filter(
            (u) =>
                u.name.toLowerCase().includes(q) ||
                u.email.toLowerCase().includes(q) ||
                (u.roles?.[0]?.name || "").toLowerCase().includes(q),
        );
    }
    return list;
});

const hasFilter = computed(() => search.value.trim() !== "");
function clearFilters() {
    search.value = "";
}

/* ---------- HELPERS ---------- */
function userInitial(name) {
    const n = (name || "").trim();
    return n ? n.charAt(0).toUpperCase() : "?";
}

const roleColor = (roleName) => {
    const map = {
        admin: "bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300",
        manager:
            "bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300",
        editor: "bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300",
        user: "bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300",
    };
    return (
        map[roleName?.toLowerCase()] ||
        "bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300"
    );
};

/* ---------- SUBMIT ---------- */
function submit() {
    if (isEdit()) {
        form.put(route("admin.users.update", form.id), {
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route("admin.users.store"), {
            onSuccess: () => resetForm(),
        });
    }
}

/* ---------- EDIT ---------- */
function editUser(user) {
    form.id = user.id;
    form.name = user.name;
    form.email = user.email;
    form.password = "";
    form.role = user.roles[0]?.name || "";
}

/* ---------- DELETE ---------- */
function deleteUser(id) {
    if (confirm("Are you sure you want to delete this user?")) {
        form.delete(route("admin.users.destroy", id), {
            onSuccess: () => resetForm(),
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
    <Head title="Users Management" />

    <FlashMessage
        v-if="$page.props.flash?.status"
        :message="$page.props.flash.status"
        type="success"
    />

    <Layout>
        <Breadcrumb />

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
            <!-- LEFT: USERS LIST -->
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
                            class="fa-solid fa-users text-indigo-600 dark:text-indigo-400"
                        ></i>
                        Users List
                    </h2>
                    <span
                        class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300"
                    >
                        {{ filteredUsers.length }} /
                        {{ users.total ?? users.data.length }}
                    </span>
                </div>

                <!-- Filter bar -->
                <div
                    class="px-5 sm:px-6 py-3 border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-700/20"
                >
                    <div class="relative">
                        <i
                            class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"
                        ></i>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Search by name, email or role..."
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
                                    User
                                </th>
                                <th class="px-4 py-3 text-left font-semibold">
                                    Role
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
                                v-for="(user, index) in filteredUsers"
                                :key="user.id"
                                class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors"
                            >
                                <td
                                    class="px-4 py-3 text-gray-500 dark:text-gray-400 font-medium"
                                >
                                    {{ index + 1 }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <!-- Avatar -->
                                        <div
                                            class="h-9 w-9 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-bold text-sm shrink-0"
                                        >
                                            <img
                                                v-if="user.image"
                                                :src="`/storage/${user.image}`"
                                                :alt="user.name"
                                                class="w-full h-full object-cover rounded-full"
                                            />
                                            <span v-else>
                                                {{ userInitial(user.name) }}
                                            </span>
                                        </div>
                                        <!-- Name + email -->
                                        <div class="min-w-0">
                                            <p
                                                class="font-medium text-gray-800 dark:text-gray-100 truncate"
                                            >
                                                {{ user.name }}
                                            </p>
                                            <p
                                                class="text-xs text-gray-500 dark:text-gray-400 truncate"
                                            >
                                                {{ user.email }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-if="user.roles?.[0]?.name"
                                        class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize"
                                        :class="roleColor(user.roles[0].name)"
                                    >
                                        {{ user.roles[0].name }}
                                    </span>
                                    <span
                                        v-else
                                        class="text-xs text-gray-400 dark:text-gray-500 italic"
                                    >
                                        N/A
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center justify-center gap-2"
                                    >
                                        <button
                                            @click="editUser(user)"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg bg-yellow-100 text-yellow-700 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300 dark:hover:bg-yellow-900/60 transition active:scale-95"
                                            aria-label="Edit user"
                                            title="Edit"
                                        >
                                            <i
                                                class="fa-solid fa-pen text-sm"
                                            ></i>
                                        </button>
                                        <button
                                            @click="deleteUser(user.id)"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 dark:hover:bg-red-900/60 transition active:scale-95"
                                            aria-label="Delete user"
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
                            <tr v-if="!users.data.length">
                                <td
                                    colspan="4"
                                    class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                                >
                                    <i
                                        class="fa-solid fa-inbox text-3xl mb-2 block"
                                    ></i>
                                    No users found.
                                </td>
                            </tr>

                            <!-- Empty: filter no match -->
                            <tr
                                v-else-if="
                                    users.data.length && !filteredUsers.length
                                "
                            >
                                <td
                                    colspan="4"
                                    class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                                >
                                    <i
                                        class="fa-solid fa-magnifying-glass text-3xl mb-2 block"
                                    ></i>
                                    No users match your search.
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
                    v-if="users.links?.length && !hasFilter"
                    class="px-5 sm:px-6 py-4 border-t border-gray-200 dark:border-gray-700"
                >
                    <Pagination :links="users.links" />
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
                        {{ isEdit() ? "Edit User" : "Create User" }}
                    </h2>
                </div>

                <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-4">
                    <TextInput
                        label="Name"
                        v-model="form.name"
                        :error="form.errors.name"
                        placeholder="User name"
                        @input="form.errors.name = null"
                    />

                    <TextInput
                        label="Email"
                        type="email"
                        v-model="form.email"
                        :error="form.errors.email"
                        placeholder="user@example.com"
                        @input="form.errors.email = null"
                    />

                    <TextInput
                        label="Password"
                        type="password"
                        v-model="form.password"
                        :error="form.errors.password"
                        :placeholder="
                            isEdit()
                                ? 'Leave blank to keep current'
                                : 'User password'
                        "
                        @input="form.errors.password = null"
                    />

                    <!-- Role select -->
                    <div>
                        <label
                            class="form-label text-sm font-medium text-gray-700 dark:text-gray-200"
                        >
                            Role
                        </label>
                        <div class="relative">
                            <select
                                v-model="form.role"
                                class="form-select text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                :class="{ 'border-red-500': form.errors.role }"
                            >
                                <option value="">Select a role</option>
                                <option
                                    v-for="role in roles"
                                    :key="role.id"
                                    :value="role.name"
                                >
                                    {{ role.name }}
                                </option>
                            </select>
                            <i
                                class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"
                            ></i>
                        </div>
                        <p
                            v-if="form.errors.role"
                            class="text-red-600 dark:text-red-400 text-sm mt-1"
                        >
                            {{ form.errors.role }}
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
