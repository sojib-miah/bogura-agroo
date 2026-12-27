<script setup>
defineOptions({ layout: null });
const props = defineProps({ status: Number });
const [title, text] = {
    401: ["Log in first", "This page is for people with an account."],
    403: ["This part is closed to you", "Your account does not have permission to open this page."],
    404: ["Nothing on this stall", "The page moved, or the shop packed it away."],
    429: ["Slow down a little", "Too many tries in a short time. Wait a minute and try again."],
    503: ["Closed for a quick clean", "We are updating the site. Come back in a few minutes."],
}[props.status] ?? ["Something broke on our side", "Try again in a moment."];
</script>

<template>
    <main class="grid min-h-dvh place-content-center justify-items-center gap-4 p-6 text-center">
        <img :src="'/favicon.svg'" alt="" class="size-16" />
        <h1 class="text-4xl">{{ title }}</h1>
        <p class="max-w-sm text-mute">{{ text }}</p>
        <a :href="status === 401 ? '/login' : '/'" class="btn">{{ status === 401 ? "Log in" : "Go to the home page" }}</a>
    </main>
</template>
