<script setup>
import { Languages } from "@lucide/vue";
import { lang } from "../lib/i18n";
const to = lang === "bn" ? ["en", "English", "EN"] : ["bn", "বাংলা", "বাং"];
</script>

<template>
    <!-- A plain link: the page has to load again in the other language -->
    <a :href="`/lang/${to[0]}`" :lang="to[0]" :hreflang="to[0]" :aria-label="to[1]" rel="nofollow" class="flex h-11 items-center gap-1.5 rounded-lg px-1 font-semibold whitespace-nowrap sm:px-2 hover:bg-soft"><Languages :size="19" class="max-sm:hidden" aria-hidden="true" /><span class="max-sm:hidden">{{ to[1] }}</span><span class="rounded-md border border-line px-1.5 text-sm sm:hidden" aria-hidden="true">{{ to[2] }}</span></a>
</template>
