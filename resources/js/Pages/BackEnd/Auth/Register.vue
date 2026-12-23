<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import TextInput from "@/Shared/TextInput.vue";
import FlashMessage from "@/Shared/FlashMessage.vue";

const form = useForm({
    name: "",
    email: "",
    termes: false,
    password: "",
    password_confirmation: "",
});

function submit() {
    form.post("/admin/register");
}
</script>

<template>
    <Head title="Register" />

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
                        class="fa-solid fa-user-plus text-indigo-700 dark:text-indigo-300 text-xl"
                    ></i>
                </div>
            </div>

            <!-- HEADING -->
            <h2
                class="text-2xl sm:text-3xl font-bold text-center text-gray-800 dark:text-gray-100 mb-1"
            >
                Create an Account
            </h2>
            <p
                class="text-center text-sm text-gray-500 dark:text-gray-400 mb-6"
            >
                Fill in the details below to get started.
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
                    label="Name"
                    v-model="form.name"
                    :error="form.errors.name"
                    placeholder="Full Name"
                    @input="form.errors.name = null"
                />

                <TextInput
                    label="Email"
                    type="email"
                    v-model="form.email"
                    :error="form.errors.email"
                    placeholder="example@gmail.com"
                    @input="form.errors.email = null"
                />

                <TextInput
                    label="Password"
                    type="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    placeholder="Choose a password"
                    @input="form.errors.password = null"
                />

                <TextInput
                    label="Confirm Password"
                    type="password"
                    v-model="form.password_confirmation"
                    :error="form.errors.password_confirmation"
                    placeholder="Repeat your password"
                    @input="form.errors.password_confirmation = null"
                />

                <!-- TERMS -->
                <div>
                    <label
                        class="inline-flex items-start gap-2 cursor-pointer select-none"
                    >
                        <input
                            type="checkbox"
                            v-model="form.termes"
                            class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-0 dark:border-gray-600 dark:bg-gray-700"
                        />
                        <span class="text-sm text-gray-700 dark:text-gray-300">
                            I agree to the
                            <a
                                href="/termes-page"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-medium text-indigo-700 dark:text-indigo-300 underline underline-offset-2 hover:text-indigo-900 dark:hover:text-indigo-200 transition-colors"
                            >
                                Terms &amp; Conditions
                            </a>
                        </span>
                    </label>

                    <p
                        v-if="form.errors.termes"
                        class="text-red-600 dark:text-red-400 text-sm mt-1.5"
                    >
                        {{ form.errors.termes }}
                    </p>
                </div>

                <!-- Submit -->
                <button
                    type="submit"
                    class="btn-success flex justify-center items-center gap-3 py-2.5 rounded-lg font-semibold shadow-md hover:shadow-lg active:scale-[0.98] transition disabled:opacity-60 disabled:cursor-not-allowed"
                    :class="{ 'btn-spinner': form.processing }"
                    :disabled="form.processing"
                >
                    <span>
                        {{ form.processing ? "Registering..." : "Register" }}
                    </span>
                    <span v-if="form.processing" class="spinner"></span>
                </button>
            </form>

            <!-- DIVIDER -->
            <div class="my-6 flex items-center gap-3">
                <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
                <span
                    class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"
                >
                    Already a member?
                </span>
                <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
            </div>

            <!-- LOGIN LINK -->
            <Link
                :href="route('login')"
                class="flex items-center justify-center gap-2 w-full py-2.5 rounded-lg text-sm font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/40 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 border border-indigo-100 dark:border-indigo-800 transition-colors"
            >
                <i class="fa-solid fa-right-to-bracket"></i>
                Back to Login
            </Link>
        </div>
    </div>
</template>

<style scoped></style>
