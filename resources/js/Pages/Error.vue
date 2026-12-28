<script setup>
import { t } from "../lib/i18n";
defineOptions({ layout: null });
const props = defineProps({ status: Number });
const [title, text] = {
    401: [t("Log in first"), t("This page is for people with an account.")],
    403: [t("This part is closed to you"), t("Your account does not have permission to open this page.")],
    404: [t("Nothing on this stall"), t("The page moved, or the shop packed it away.")],
    429: [t("Slow down a little"), t("Too many tries in a short time. Wait a minute and try again.")],
    503: [t("Closed for a quick clean"), t("We are updating the site. Come back in a few minutes.")],
}[props.status] ?? [t("Something broke on our side"), t("Try again in a moment.")];
</script>

<template>
    <main class="grid min-h-dvh place-content-center justify-items-center gap-4 p-6 text-center">
        <img :src="'/favicon.svg'" alt="" class="size-16" />
        <h1 class="text-4xl">{{ title }}</h1>
        <p class="max-w-sm text-mute">{{ text }}</p>
        <a :href="status === 401 ? '/login' : '/'" class="btn">{{ status === 401 ? t('Log in') : t('Go to the home page') }}</a>
    </main>
</template>
