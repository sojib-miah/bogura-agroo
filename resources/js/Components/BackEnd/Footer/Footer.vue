<script setup>
const currentYear = new Date().getFullYear();
</script>

<template>
    <footer
        class="w-full py-3 sm:py-4 md:py-5 px-4 bg-indigo-800 text-white flex justify-center items-center text-center text-sm sm:text-base leading-relaxed"
        role="contentinfo"
        aria-label="Footer"
    >
        <p class="max-w-full break-words">
            Copyright &copy; {{ currentYear }} . All Rights Reserved |
            <a
                target="_blank"
                rel="noopener noreferrer"
                href="https://sojib.comitsbd.com"
                class="text-blue-300 hover:text-blue-200 underline underline-offset-2 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2 focus:ring-offset-indigo-800 rounded"
                aria-label="Visit Md Sojib Mia's website (opens in a new tab)"
            >
                Md: Sojib Mia
            </a>
        </p>
    </footer>
</template>

<style scoped></style>
