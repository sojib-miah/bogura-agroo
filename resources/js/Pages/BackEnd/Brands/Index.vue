<script setup>
import { ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import Pagination from "@/Shared/Pagination.vue";
import TextInput from "@/Shared/TextInput.vue";
import BrandForm from "./Form.vue";

const props = defineProps({
    brands: Object,
    filters: Object,
});

const search = ref(props.filters?.search || "");
const showForm = ref(false);
const editing = ref(null);

function applyFilters() {
    router.get(
        route("admin.brands.index"),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
}

function openCreate() {
    editing.value = null;
    showForm.value = true;
}

function openEdit(brand) {
    editing.value = brand;
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
    editing.value = null;
}

function destroy(brand) {
    if (confirm(`Delete "${brand.name}"?`)) {
        router.delete(route("admin.brands.destroy", brand.id));
    }
}
</script>

<template>
    <Head title="Brands Management" />

    <Layout>
        <Breadcrumb :items="[{ label: 'Brands' }]" />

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

        <div
            class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4 mb-5"
        >
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <TextInput
                        v-model="search"
                        placeholder="Search brands..."
                        icon="fa-solid fa-magnifying-glass"
                        @input="applyFilters"
                    />
                </div>
                <button
                    @click="openCreate"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition shrink-0"
                >
                    <i class="fa-solid fa-plus"></i>
                    New Brand
                </button>
            </div>
        </div>

        <div
            class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead
                        class="bg-gray-50 dark:bg-gray-700/50 text-gray-600 dark:text-gray-300"
                    >
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold w-14">
                                #
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Logo
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Name
                            </th>
                            <th class="px-4 py-3 text-center font-semibold">
                                Products
                            </th>
                            <th class="px-4 py-3 text-center font-semibold">
                                Status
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
                            v-for="(brand, index) in brands.data"
                            :key="brand.id"
                            class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors"
                        >
                            <td
                                class="px-4 py-3 text-gray-500 dark:text-gray-400"
                            >
                                {{ index + 1 }}
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    class="h-10 w-10 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center overflow-hidden"
                                >
                                    <img
                                        v-if="brand.logo"
                                        :src="`/storage/${brand.logo}`"
                                        :alt="brand.name"
                                        class="w-full h-full object-contain p-1"
                                    />
                                    <i
                                        v-else
                                        class="fa-solid fa-tag text-gray-400"
                                    ></i>
                                </div>
                            </td>
                            <td
                                class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100"
                            >
                                {{ brand.name }}
                            </td>
                            <td
                                class="px-4 py-3 text-center text-gray-700 dark:text-gray-300"
                            >
                                {{ brand.products_count }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="
                                        brand.is_active
                                            ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'
                                            : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400'
                                    "
                                >
                                    {{
                                        brand.is_active ? "Active" : "Inactive"
                                    }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    class="flex items-center justify-center gap-1.5"
                                >
                                    <button
                                        @click="openEdit(brand)"
                                        class="h-8 px-3 rounded-lg bg-yellow-100 text-yellow-700 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300 transition"
                                        title="Edit"
                                    >
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    <button
                                        @click="destroy(brand)"
                                        class="h-8 px-3 rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 transition"
                                        title="Delete"
                                    >
                                        <i
                                            class="fa-solid fa-trash text-xs"
                                        ></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!brands.data.length">
                            <td
                                colspan="6"
                                class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                            >
                                <i
                                    class="fa-solid fa-inbox text-3xl mb-2 block"
                                ></i>
                                No brands found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="brands.links?.length"
                class="px-5 sm:px-6 py-4 border-t border-gray-200 dark:border-gray-700"
            >
                <Pagination :links="brands.links" />
            </div>
        </div>

        <BrandForm v-if="showForm" :brand="editing" @close="closeForm" />
    </Layout>
</template>
