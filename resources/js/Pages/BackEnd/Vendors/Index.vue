<script setup>
import { ref } from "vue";
import { Head, router } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import Pagination from "@/Shared/Pagination.vue";
import TextInput from "@/Shared/TextInput.vue";
import SelectInput from "@/Shared/SelectInput.vue";

const props = defineProps({
    vendors: Object,
    filters: Object,
});

const search = ref(props.filters?.search || "");
const status = ref(props.filters?.status || "");

function applyFilters() {
    router.get(
        route("admin.vendors.index"),
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function approve(vendor) {
    if (confirm(`Approve "${vendor.shop_name}"?`)) {
        router.post(route("admin.vendors.approve", vendor.id));
    }
}

function reject(vendor) {
    if (confirm(`Reject "${vendor.shop_name}"?`)) {
        router.post(route("admin.vendors.reject", vendor.id));
    }
}

function updateCommission(vendor, rate) {
    router.patch(route("admin.vendors.commission", vendor.id), {
        commission_rate: rate,
    });
}

function destroy(vendor) {
    if (confirm(`Delete "${vendor.shop_name}" permanently?`)) {
        router.delete(route("admin.vendors.destroy", vendor.id));
    }
}

const statusOptions = [
    { label: "Pending", value: "pending" },
    { label: "Approved", value: "approved" },
    { label: "Rejected", value: "rejected" },
    { label: "Suspended", value: "suspended" },
];

function statusClass(status) {
    return (
        {
            pending:
                "bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300",
            approved:
                "bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300",
            rejected:
                "bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300",
            suspended:
                "bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300",
        }[status] || "bg-gray-100 text-gray-700"
    );
}
</script>

<template>
    <Head title="Vendors Management" />

    <Layout>
        <Breadcrumb :items="[{ label: 'Vendors' }]" />

        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <!-- Filters -->
        <div
            class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4 mb-5"
        >
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <TextInput
                    v-model="search"
                    placeholder="Search shop or email..."
                    icon="fa-solid fa-magnifying-glass"
                    @input="applyFilters"
                />
                <SelectInput
                    v-model="status"
                    :options="statusOptions"
                    placeholder="All statuses"
                    @update:modelValue="applyFilters"
                />
                <button
                    type="button"
                    @click="
                        search = '';
                        status = '';
                        applyFilters();
                    "
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition"
                >
                    <i class="fa-solid fa-rotate-right"></i>
                    Reset
                </button>
            </div>
        </div>

        <!-- Table card -->
        <div
            class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
        >
            <div
                class="px-5 sm:px-6 py-4 border-b border-gray-200 dark:border-gray-700"
            >
                <h2
                    class="text-lg sm:text-xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2"
                >
                    <i
                        class="fa-solid fa-store text-indigo-600 dark:text-indigo-400"
                    ></i>
                    Vendors
                    <span
                        class="text-xs font-semibold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300"
                    >
                        {{ vendors.total ?? vendors.data.length }}
                    </span>
                </h2>
            </div>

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
                                Shop
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Owner
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Location
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">
                                Status
                            </th>
                            <th class="px-4 py-3 text-center font-semibold">
                                Products
                            </th>
                            <th class="px-4 py-3 text-center font-semibold">
                                Commission
                            </th>
                            <th
                                class="px-4 py-3 text-center font-semibold w-52"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-gray-100 dark:divide-gray-700"
                    >
                        <tr
                            v-for="(vendor, index) in vendors.data"
                            :key="vendor.id"
                            class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors"
                        >
                            <td
                                class="px-4 py-3 text-gray-500 dark:text-gray-400"
                            >
                                {{ index + 1 }}
                            </td>

                            <td class="px-4 py-3">
                                <p
                                    class="font-medium text-gray-800 dark:text-gray-100"
                                >
                                    {{ vendor.shop_name }}
                                </p>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ vendor.slug }}
                                </p>
                            </td>

                            <td class="px-4 py-3">
                                <p
                                    class="text-sm text-gray-800 dark:text-gray-100"
                                >
                                    {{ vendor.user?.name }}
                                </p>
                                <p
                                    class="text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ vendor.user?.email }}
                                </p>
                            </td>

                            <td
                                class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400"
                            >
                                <p>
                                    {{ vendor.district || "—" }},
                                    {{ vendor.division || "—" }}
                                </p>
                                <p v-if="vendor.upozilla">
                                    {{ vendor.upozilla }}
                                </p>
                            </td>

                            <td class="px-4 py-3">
                                <span
                                    class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize"
                                    :class="statusClass(vendor.status)"
                                >
                                    {{ vendor.status }}
                                </span>
                            </td>

                            <td
                                class="px-4 py-3 text-center text-gray-700 dark:text-gray-300 font-medium"
                            >
                                {{ vendor.products_count }}
                            </td>

                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <input
                                        type="number"
                                        :value="vendor.commission_rate"
                                        @change="
                                            updateCommission(
                                                vendor,
                                                $event.target.value,
                                            )
                                        "
                                        min="0"
                                        max="100"
                                        step="0.5"
                                        class="form-input w-20 text-sm text-center"
                                    />
                                    <span class="text-gray-500 text-xs">%</span>
                                </div>
                            </td>

                            <td class="px-4 py-3">
                                <div
                                    class="flex items-center justify-center gap-1.5 flex-wrap"
                                >
                                    <button
                                        v-if="vendor.status === 'pending'"
                                        @click="approve(vendor)"
                                        class="h-8 px-3 rounded-lg bg-green-100 text-green-700 hover:bg-green-200 dark:bg-green-900/40 dark:text-green-300 dark:hover:bg-green-900/60 text-xs font-semibold transition"
                                        title="Approve"
                                    >
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                    <button
                                        v-if="vendor.status === 'pending'"
                                        @click="reject(vendor)"
                                        class="h-8 px-3 rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 dark:hover:bg-red-900/60 text-xs font-semibold transition"
                                        title="Reject"
                                    >
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                    <button
                                        v-if="vendor.status === 'approved'"
                                        @click="reject(vendor)"
                                        class="h-8 px-3 rounded-lg bg-yellow-100 text-yellow-700 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300 dark:hover:bg-yellow-900/60 text-xs font-semibold transition"
                                        title="Suspend"
                                    >
                                        <i class="fa-solid fa-ban"></i>
                                    </button>
                                    <button
                                        @click="destroy(vendor)"
                                        class="h-8 px-3 rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 text-xs font-semibold transition"
                                        title="Delete"
                                    >
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!vendors.data.length">
                            <td
                                colspan="8"
                                class="px-4 py-10 text-center text-gray-400 dark:text-gray-500"
                            >
                                <i
                                    class="fa-solid fa-inbox text-3xl mb-2 block"
                                ></i>
                                No vendors found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="vendors.links?.length"
                class="px-5 sm:px-6 py-4 border-t border-gray-200 dark:border-gray-700"
            >
                <Pagination :links="vendors.links" />
            </div>
        </div>
    </Layout>
</template>
