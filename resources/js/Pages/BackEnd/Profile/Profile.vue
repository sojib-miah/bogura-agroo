<script setup>
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import { route } from "ziggy-js";
import Layout from "@/Components/BackEnd/Layout/Layout.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";
import TextInput from "@/Shared/TextInput.vue";
import FileInput from "@/Shared/FileInput.vue";

const user = usePage().props.user;

const form = useForm({
    name: user.name,
    image: null,
    old_password: "",
    new_password: "",
    new_password_confirmation: "",
});

/* Live image preview when user picks a file */
const previewUrl = ref(null);

function onImageChange(file) {
    // FileInput emits either File or null – handle both
    form.image = file;
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
    if (file instanceof File) {
        previewUrl.value = URL.createObjectURL(file);
    }
}

const avatarSrc = computed(() => {
    if (previewUrl.value) return previewUrl.value;
    if (user.image) return `/storage/${user.image}`;
    return null;
});

const userInitial = computed(() => {
    const name = (form.name || user.name || "").trim();
    return name ? name.charAt(0).toUpperCase() : "?";
});

function submit() {
    form.post(route("admin.profile.update"), {
        preserveScroll: true,
        forceFormData: true, // ✅ ensures file upload works with image
        onSuccess: () => {
            router.reload({ only: ["auth", "user"] });
        },
    });
}
</script>

<template>
    <Layout>
        <Head title="Edit Profile" />

        <FlashMessage
            v-if="$page.props.flash?.status"
            :message="$page.props.flash.status"
            type="success"
        />

        <div class="max-w-4xl mx-auto">
            <!-- PROFILE HEADER -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden mb-5"
            >
                <!-- Cover gradient -->
                <div
                    class="h-24 sm:h-28 bg-gradient-to-r from-indigo-600 via-indigo-700 to-purple-700"
                ></div>

                <div
                    class="px-5 sm:px-6 pb-5 -mt-12 sm:-mt-14 flex flex-col sm:flex-row sm:items-end gap-4"
                >
                    <!-- Avatar -->
                    <div class="relative shrink-0">
                        <div
                            class="h-24 w-24 sm:h-28 sm:w-28 rounded-full border-4 border-white dark:border-gray-800 overflow-hidden bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center shadow-lg"
                        >
                            <img
                                v-if="avatarSrc"
                                :src="avatarSrc"
                                alt="Profile picture"
                                class="w-full h-full object-cover"
                            />
                            <span
                                v-else
                                class="text-3xl sm:text-4xl font-bold text-indigo-700 dark:text-indigo-300"
                            >
                                {{ userInitial }}
                            </span>
                        </div>
                    </div>

                    <!-- Name + email -->
                    <div class="flex-1 min-w-0 sm:pb-1">
                        <h1
                            class="text-xl sm:text-2xl font-bold text-gray-800 dark:text-gray-100 truncate"
                        >
                            {{ form.name || user.name }}
                        </h1>
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400 truncate"
                        >
                            {{ user.email }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- FORM CARD -->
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
                            class="fa-solid fa-user-pen text-indigo-600 dark:text-indigo-400"
                        ></i>
                        Edit Profile
                    </h2>
                </div>

                <form @submit.prevent="submit" class="p-5 sm:p-6 space-y-6">
                    <!-- SECTION: Basic info -->
                    <section>
                        <h3
                            class="text-sm font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-3"
                        >
                            Basic Information
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <TextInput
                                    id="name"
                                    label="Name"
                                    v-model="form.name"
                                    :error="form.errors.name"
                                    placeholder="Enter your name"
                                    @input="form.errors.name = null"
                                />
                            </div>

                            <!-- Profile picture -->
                            <div class="sm:col-span-2">
                                <label
                                    class="form-label text-sm font-medium text-gray-700 dark:text-gray-200"
                                >
                                    Profile Picture
                                </label>

                                <div
                                    class="flex flex-col sm:flex-row sm:items-center gap-4"
                                >
                                    <!-- small preview -->
                                    <div
                                        class="h-16 w-16 rounded-full border-2 border-gray-200 dark:border-gray-600 overflow-hidden bg-indigo-100 dark:bg-indigo-900 flex items-center justify-center shrink-0"
                                    >
                                        <img
                                            v-if="avatarSrc"
                                            :src="avatarSrc"
                                            alt="Preview"
                                            class="w-full h-full object-cover"
                                        />
                                        <span
                                            v-else
                                            class="text-lg font-bold text-indigo-700 dark:text-indigo-300"
                                        >
                                            {{ userInitial }}
                                        </span>
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <FileInput
                                            :model-value="form.image"
                                            @update:model-value="onImageChange"
                                            label=""
                                            accept="image/*"
                                            :multiple="false"
                                            :error="form.errors.image"
                                        />
                                        <p
                                            class="text-xs text-gray-500 dark:text-gray-400 mt-1"
                                        >
                                            JPG, PNG or WEBP · Max 2MB
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- DIVIDER -->
                    <div class="h-px bg-gray-100 dark:bg-gray-700"></div>

                    <!-- SECTION: Password -->
                    <section>
                        <h3
                            class="text-sm font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-3"
                        >
                            Change Password
                        </h3>
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400 mb-4"
                        >
                            Leave blank if you don't want to change your
                            password.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <TextInput
                                    id="old_password"
                                    label="Current Password"
                                    type="password"
                                    v-model="form.old_password"
                                    :error="form.errors.old_password"
                                    placeholder="Enter current password"
                                    @input="form.errors.old_password = null"
                                />
                            </div>

                            <TextInput
                                id="new_password"
                                label="New Password"
                                type="password"
                                v-model="form.new_password"
                                :error="form.errors.new_password"
                                placeholder="New password"
                                @input="form.errors.new_password = null"
                            />

                            <TextInput
                                id="new_password_confirmation"
                                label="Confirm New Password"
                                type="password"
                                v-model="form.new_password_confirmation"
                                :error="form.errors.new_password_confirmation"
                                placeholder="Repeat new password"
                                @input="
                                    form.errors.new_password_confirmation = null
                                "
                            />
                        </div>
                    </section>

                    <!-- ACTIONS -->
                    <div
                        class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700"
                    >
                        <button
                            type="button"
                            @click="form.reset()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition active:scale-[0.98]"
                        >
                            <i class="fa-solid fa-rotate-left"></i>
                            Reset
                        </button>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white shadow-sm bg-indigo-600 hover:bg-indigo-700 transition active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed"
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
                                    : "Update Profile"
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Layout>
</template>

<style scoped></style>
