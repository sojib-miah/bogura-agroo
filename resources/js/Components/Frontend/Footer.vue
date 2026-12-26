<script setup>
import { Link } from "@inertiajs/vue3";
import { route } from "ziggy-js";
</script>

<template>
    <footer class="w-full bg-indigo-900 dark:bg-gray-900 text-indigo-100">
        <div
            class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10"
        >
            <div
                class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 sm:gap-8"
            >
                <div>
                    <h3 class="text-white font-bold text-lg mb-3">
                        Bogura Agroo
                    </h3>
                    <p class="text-sm text-indigo-300 leading-relaxed">
                        বাংলাদেশের বিশ্বস্ত multivendor marketplace — স্থানীয়
                        দোকান থেকে সরাসরি কিনুন।
                    </p>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-3">Quick Links</h4>
                    <ul class="space-y-2 text-sm">
                        <li>
                            <Link
                                :href="route('home')"
                                class="hover:text-white transition"
                                >Home</Link
                            >
                        </li>
                        <li>
                            <Link
                                :href="route('home')"
                                class="hover:text-white transition"
                                >Products</Link
                            >
                        </li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-3">For Vendors</h4>
                    <ul class="space-y-2 text-sm">
                        <li>
                            <Link
                                :href="route('register')"
                                class="hover:text-white transition"
                                >Sell on Bogura Agroo</Link
                            >
                        </li>
                        <li>
                            <Link
                                :href="route('login')"
                                class="hover:text-white transition"
                                >Vendor Login</Link
                            >
                        </li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold mb-3">Contact</h4>
                    <ul class="space-y-2 text-sm text-indigo-300">
                        <li>
                            <i class="fa-solid fa-envelope mr-2"></i>
                            support@boguraagroo.com
                        </li>
                        <li>
                            <i class="fa-solid fa-phone mr-2"></i> +880
                            1XXX-XXXXXX
                        </li>
                    </ul>
                </div>
            </div>
            <div
                class="border-t border-indigo-800 mt-8 pt-4 text-center text-xs text-indigo-400"
            >
                Copyright &copy; {{ new Date().getFullYear() }} Bogura Agroo.
                All Rights Reserved.
            </div>
        </div>
    </footer>
</template>
