<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import FrontendLayout from "@/Layouts/FrontendLayout.vue";
import TextInput from "@/Shared/TextInput.vue";

defineOptions({ layout: FrontendLayout });

const form = useForm({ email: "", password: "", remember: false });

function submit() {
    form.post(route("login"));
}
</script>

<template>
    <Head title="Login" />

    <div
        class="min-h-[80vh] flex items-center justify-center bg-gradient-to-br from-indigo-900 via-indigo-800 to-purple-900 p-4 sm:p-6"
    >
        <div
            class="w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-6 sm:p-8 border border-indigo-100 dark:border-gray-700"
        >
            <div class="flex justify-center mb-4">
                <div
                    class="h-14 w-14 rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center"
                >
                    <i
                        class="fa-solid fa-right-to-bracket text-indigo-700 dark:text-indigo-300 text-xl"
                    ></i>
                </div>
            </div>

            <h2
                class="text-2xl font-bold text-center text-gray-800 dark:text-gray-100 mb-1"
            >
                Welcome Back
            </h2>
            <p
                class="text-center text-sm text-gray-500 dark:text-gray-400 mb-6"
            >
                Login to your account
            </p>

            <form @submit.prevent="submit" class="space-y-4">
                <TextInput
                    label="Email"
                    type="email"
                    v-model="form.email"
                    :error="form.errors.email"
                    placeholder="you@example.com"
                    required
                />
                <TextInput
                    label="Password"
                    type="password"
                    v-model="form.password"
                    :error="form.errors.password"
                    placeholder="Your password"
                    required
                />

                <label
                    class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer"
                >
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                    />
                    Remember me
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition disabled:opacity-60"
                >
                    <i
                        class="fa-solid"
                        :class="
                            form.processing
                                ? 'fa-spinner fa-spin'
                                : 'fa-right-to-bracket'
                        "
                    ></i>
                    {{ form.processing ? "Logging in..." : "Login" }}
                </button>
            </form>

            <p
                class="text-center text-sm text-gray-500 dark:text-gray-400 mt-6"
            >
                Don't have an account?
                <Link
                    :href="route('register')"
                    class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline"
                    >Register</Link
                >
            </p>
        </div>
    </div>
</template>
