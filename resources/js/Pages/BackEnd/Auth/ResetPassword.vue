<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import TextInput from "@/Shared/TextInput.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";

const page = usePage();
const form = useForm({
    email: page.props.email || "",
    token: page.props.token || "",
    password: "",
    password_confirmation: "",
});

function submit() {
    form.post("/admin/reset-password");
}
</script>

<template>
    <Head title="Reset Password" />

    <div
        class="min-h-screen flex items-center justify-center bg-gradient-to-br from-indigo-900 via-indigo-800 to-indigo-950 dark:from-gray-900 dark:via-gray-900 dark:to-black p-4 sm:p-6"
    >
        <!-- Decorative background blobs (pure CSS, lightweight) -->
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <div
                class="absolute -top-24 -left-24 h-72 w-72 rounded-full bg-indigo-500/20 blur-3xl"
            ></div>
            <div
                class="absolute -bottom-24 -right-24 h-72 w-72 rounded-full bg-purple-500/20 blur-3xl"
            ></div>
        </div>

        <!-- CARD -->
        <div
            class="relative w-full max-w-md bg-white dark:bg-gray-800 shadow-2xl rounded-2xl p-6 sm:p-8 border border-indigo-100 dark:border-gray-700"
        >
            <!-- ICON -->
            <div class="flex justify-center mb-4">
                <div
                    class="h-14 w-14 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center"
                >
                    <i
                        class="fa-solid fa-lock text-indigo-700 dark:text-indigo-300 text-xl"
                    ></i>
                </div>
            </div>

            <!-- HEADING -->
            <h2
                class="text-2xl sm:text-3xl font-bold text-center text-gray-800 dark:text-gray-100 mb-1"
            >
                Reset Password
            </h2>
            <p
                class="text-center text-sm text-gray-500 dark:text-gray-400 mb-6"
            >
                Enter your new password below.
            </p>

            <!-- FLASH MESSAGES -->
            <div class="space-y-2 mb-4">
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
                <FlashMessage
                    v-if="$page.props.flash?.warning"
                    :message="$page.props.flash.warning"
                    type="warning"
                />
            </div>

            <!-- FORM -->
            <form @submit.prevent="submit" class="space-y-4">
                <TextInput
                    label="Email"
                    type="email"
                    v-model="form.email"
                    :error="form.errors.email"
                    placeholder="Your email"
                    @input="form.errors.email = null"
                />

                <TextInput
                    label="New Password"
                    type="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    placeholder="New password"
                    @input="form.errors.password = null"
                />

                <TextInput
                    label="Confirm Password"
                    type="password"
                    v-model="form.password_confirmation"
                    :error="form.errors.password_confirmation"
                    placeholder="Confirm password"
                    @input="form.errors.password_confirmation = null"
                />

                <!-- ACTIONS -->
                <div
                    class="flex flex-col-reverse sm:flex-row sm:justify-between sm:items-center gap-3 pt-2"
                >
                    <Link
                        :href="route('login')"
                        class="inline-flex items-center justify-center gap-2 text-sm font-medium text-indigo-700 dark:text-indigo-300 hover:text-indigo-900 dark:hover:text-indigo-200 underline underline-offset-4 transition-colors"
                    >
                        <i class="fa-solid fa-arrow-left-long"></i>
                        Back to Login
                    </Link>

                    <button
                        type="submit"
                        class="btn fw-normal rounded-lg flex justify-center items-center gap-3 px-5 py-2.5 text-sm font-semibold shadow-md hover:shadow-lg active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed w-full sm:w-auto"
                        :class="{ 'btn-spinner': form.processing }"
                        :disabled="form.processing"
                    >
                        <span>
                            {{
                                form.processing
                                    ? "Resetting..."
                                    : "Reset Password"
                            }}
                        </span>
                        <span v-if="form.processing" class="spinner"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped></style>
