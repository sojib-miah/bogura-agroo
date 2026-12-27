<script setup>
defineProps({ title: String, wide: Boolean });
</script>

<template>
    <div class="mx-auto w-full px-4 pt-10 sm:pt-14" :class="wide ? 'max-w-xl' : 'max-w-md'">
        <section class="card p-6 sm:p-8">
            <h1 class="mb-5 text-3xl">{{ title }}</h1>
            <slot />
        </section>
        <p class="mt-5 text-center text-mute"><slot name="foot" /></p>
    </div>
</template>
