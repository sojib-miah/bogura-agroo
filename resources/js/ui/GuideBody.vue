<script setup>
defineProps({ guide: Object });
</script>

<template>
    <div class="grid items-start gap-8 lg:grid-cols-[250px_minmax(0,1fr)]">
        <nav class="card grid gap-0.5 p-2.5 lg:sticky lg:top-36" :aria-label="t('Contents')">
            <a v-for="(s, i) in guide.sections" :key="i" :href="`#part-${i + 1}`" class="rounded-lg px-3 py-1.5 hover:bg-soft hover:text-leaf">{{ s.title }}</a>
        </nav>
        <article class="max-w-[72ch]">
            <div class="prose-text" v-html="guide.intro" />
            <section v-for="(s, i) in guide.sections" :id="`part-${i + 1}`" :key="i" class="scroll-mt-36 pt-8">
                <h2 class="mb-3 text-2xl">{{ s.title }}</h2>
                <div class="prose-text" v-html="s.html" />
            </section>
        </article>
    </div>
</template>
