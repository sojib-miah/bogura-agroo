<script setup>
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { ref, computed, onUnmounted } from "vue";
import { route } from "ziggy-js";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import Breadcrumb from "@/Shared/Breadcrumb.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import FileInput from "@/Shared/FileInput.vue";

const page = usePage();

const form = useForm({
    logo: null,
    favaicon: null,
});

/* ---------- Live previews ---------- */
const logoPreview = ref(null);
const faviconPreview = ref(null);

function handleLogo(file) {
    form.logo = file;
    if (logoPreview.value) URL.revokeObjectURL(logoPreview.value);
    logoPreview.value = file instanceof File ? URL.createObjectURL(file) : null;
}

function handleFavicon(file) {
    form.favaicon = file;
    if (faviconPreview.value) URL.revokeObjectURL(faviconPreview.value);
    faviconPreview.value =
        file instanceof File ? URL.createObjectURL(file) : null;
}

onUnmounted(() => {
    if (logoPreview.value) URL.revokeObjectURL(logoPreview.value);
    if (faviconPreview.value) URL.revokeObjectURL(faviconPreview.value);
});

const logoUrl = computed(
    () =>
        logoPreview.value ||
        (page.props.site?.logo ? `/storage/${page.props.site.logo}` : null),
);

const faviconUrl = computed(
    () =>
        faviconPreview.value ||
        (page.props.site?.favaicon
            ? `/storage/${page.props.site.favaicon}`
            : null),
);

/* ---------- Submit ---------- */
function submit() {
    form.post(route("admin.sitesetting.update"), {
        preserveScroll: true,
        forceFormData: true, // ✅ ensures file upload works
        onSuccess: () => {
            router.reload({ only: ["site"] });
        },
    });
}
</script>

<template>
    <Head title="Site Settings" />

    <FlashMessage
        v-if="$page.props.flash?.status"
        :message="$page.props.flash.status"
        type="success"
    />

    <Layout>
        <Breadcrumb />

        <div class="max-w-3xl mx-auto">
            <!-- CARD -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden"
            >
                <!-- Header -->
                <div
                    class="px-5 sm:px-6 py-4 border-b border-gray-200 dark:border-gray-700"
                >
                    <h2
                        class="text-lg sm:text-xl font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2"
                    >
                        <i
                            class="fa-solid fa-gear text-indigo-600 dark:text-indigo-400"
                        ></i>
                        Site Settings
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Update your site logo and favicon.
                    </p>
                </div>

                <!-- Form -->
                <form
                    @submit.prevent="submit"
                    enctype="multipart/form-data"
                    class="p-5 sm:p-6 space-y-6"
                >
                    <!-- Upload grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <!-- LOGO -->
                        <div
                            class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 bg-gray-50/50 dark:bg-gray-700/20"
                        >
                            <label
                                class="text-sm font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2 mb-3"
                            >
                                <i
                                    class="fa-solid fa-image text-indigo-500 dark:text-indigo-400"
                                ></i>
                                Site Logo
                            </label>

                            <div class="flex items-start gap-4">
                                <!-- Preview box -->
                                <div
                                    class="h-20 w-20 sm:h-24 sm:w-24 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 flex items-center justify-center overflow-hidden shrink-0"
                                >
                                    <img
                                        v-if="logoUrl"
                                        :src="logoUrl"
                                        alt="Site logo"
                                        class="max-h-full max-w-full object-contain p-1"
                                    />
                                    <i
                                        v-else
                                        class="fa-solid fa-image text-gray-300 dark:text-gray-600 text-2xl"
                                    ></i>
                                </div>

                                <!-- Upload control -->
                                <div class="flex-1 min-w-0">
                                    <FileInput
                                        :model-value="form.logo"
                                        @update:model-value="handleLogo"
                                        label=""
                                        accept="image/*"
                                        :multiple="false"
                                        :error="form.errors.logo"
                                    />
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400 mt-2"
                                    >
                                        PNG, JPG or SVG · Max 2MB
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- FAVICON -->
                        <div
                            class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 bg-gray-50/50 dark:bg-gray-700/20"
                        >
                            <label
                                class="text-sm font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2 mb-3"
                            >
                                <i
                                    class="fa-solid fa-star text-indigo-500 dark:text-indigo-400"
                                ></i>
                                Site Favicon
                            </label>

                            <div class="flex items-start gap-4">
                                <!-- Preview box -->
                                <div
                                    class="h-20 w-20 sm:h-24 sm:w-24 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 flex items-center justify-center overflow-hidden shrink-0"
                                >
                                    <img
                                        v-if="faviconUrl"
                                        :src="faviconUrl"
                                        alt="Site favicon"
                                        class="max-h-full max-w-full object-contain p-1"
                                    />
                                    <i
                                        v-else
                                        class="fa-solid fa-star text-gray-300 dark:text-gray-600 text-2xl"
                                    ></i>
                                </div>

                                <!-- Upload control -->
                                <div class="flex-1 min-w-0">
                                    <FileInput
                                        :model-value="form.favaicon"
                                        @update:model-value="handleFavicon"
                                        label=""
                                        accept="image/*"
                                        :multiple="false"
                                        :error="form.errors.favaicon"
                                    />
                                    <p
                                        class="text-xs text-gray-500 dark:text-gray-400 mt-2"
                                    >
                                        Square PNG or ICO · 32×32 or 64×64
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div
                        class="flex justify-end pt-2 border-t border-gray-100 dark:border-gray-700"
                    >
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-sm font-semibold text-white shadow-sm bg-indigo-600 hover:bg-indigo-700 transition active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed"
                            :disabled="form.processing"
                        >
                            <i
                                class="fa-solid"
                                :class="
                                    form.processing
                                        ? 'fa-spinner fa-spin'
                                        : 'fa-check'
                                "
                            ></i>
                            {{
                                form.processing
                                    ? "Updating..."
                                    : "Update Settings"
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Layout>
</template>

<style scoped></style>
