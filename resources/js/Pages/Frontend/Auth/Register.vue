<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import { ref } from "vue";
import FrontendLayout from "@/Layouts/FrontendLayout.vue";
import TextInput from "@/Shared/TextInput.vue";

defineOptions({ layout: FrontendLayout });

const asVendor = ref(false);

const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    as_vendor: false,
    shop_name: "",
});

function submit() {
    form.post(route("register"));
}
</script>

<template>
    <Head title="Register" />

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
                        class="fa-solid fa-user-plus text-indigo-700 dark:text-indigo-300 text-xl"
                    ></i>
                </div>
            </div>

            <h2
                class="text-2xl font-bold text-center text-gray-800 dark:text-gray-100 mb-1"
            >
                Create an Account
            </h2>
            <p
                class="text-center text-sm text-gray-500 dark:text-gray-400 mb-6"
            >
                Join as a customer or start selling as a vendor.
            </p>

            <form @submit.prevent="submit" class="space-y-4">
                <!-- Toggle -->
                <div
                    class="grid grid-cols-2 gap-2 p-1 rounded-lg bg-gray-100 dark:bg-gray-700"
                >
                    <button
                        type="button"
                        @click="
                            asVendor = false;
                            form.as_vendor = false;
                        "
                        class="py-2 rounded-md text-sm font-semibold transition"
                        :class="
                            !asVendor
                                ? 'bg-white dark:bg-gray-800 text-indigo-700 dark:text-indigo-300 shadow'
                                : 'text-gray-600 dark:text-gray-300'
                        "
                    >
                        <i class="fa-solid fa-user mr-1"></i> Customer
                    </button>
                    <button
                        type="button"
                        @click="
                            asVendor = true;
                            form.as_vendor = true;
                        "
                        class="py-2 rounded-md text-sm font-semibold transition"
                        :class="
                            asVendor
                                ? 'bg-white dark:bg-gray-800 text-indigo-700 dark:text-indigo-300 shadow'
                                : 'text-gray-600 dark:text-gray-300'
                        "
                    >
                        <i class="fa-solid fa-store mr-1"></i> Vendor
                    </button>
                </div>

                <TextInput
                    label="Name"
                    v-model="form.name"
                    :error="form.errors.name"
                    placeholder="Full name"
                    required
                />
                <TextInput
                    v-if="asVendor"
                    label="Shop Name"
                    v-model="form.shop_name"
                    :error="form.errors.shop_name"
                    placeholder="Your shop name"
                    required
                />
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
                    placeholder="Min 6 characters"
                    required
                />
                <TextInput
                    label="Confirm Password"
                    type="password"
                    v-model="form.password_confirmation"
                    :error="form.errors.password_confirmation"
                    placeholder="Repeat password"
                    required
                />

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
                                : 'fa-user-plus'
                        "
                    ></i>
                    {{ form.processing ? "Registering..." : "Register" }}
                </button>
            </form>

            <p
                class="text-center text-sm text-gray-500 dark:text-gray-400 mt-6"
            >
                Already have an account?
                <Link
                    :href="route('login')"
                    class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline"
                    >Login</Link
                >
            </p>
        </div>
    </div>
</template>
