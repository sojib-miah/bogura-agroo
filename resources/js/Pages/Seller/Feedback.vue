<script setup>
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import { date } from "../../lib/format";
import { complain } from "../../lib/toast";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Stars from "../../ui/Stars.vue";

const props = defineProps({ questions: Array, reviews: Object });
const answers = ref(Object.fromEntries(props.questions.map((q) => [q.id, q.answer ?? ""])));
const replies = ref(Object.fromEntries(props.reviews.data.map((r) => [r.id, r.reply ?? ""])));
const opts = { preserveScroll: true, preserveState: true, onError: complain };
</script>

<template>
    <PageHead :title="t('Questions and reviews')" />
    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-2 text-xl">{{ t("Questions") }}</h2>
            <div class="card divide-y divide-line">
                <form v-for="q in questions" :key="q.id" class="grid gap-2 p-4" @submit.prevent="router.post(`/seller/questions/${q.id}/answer`, { answer: answers[q.id] }, opts)"><p class="text-sm text-mute">{{ t(":name about", { name: q.user.name }) }} <Link :href="`/product/${q.product.slug}`" class="link">{{ q.product.name }}</Link></p><b>{{ q.question }}</b><textarea v-model="answers[q.id]" rows="2" class="input" required :placeholder="t('Your answer, shown on the product page')" :aria-label="t('Your answer')" /><button class="btn-line btn-sm justify-self-start">{{ q.answer ? t('Update answer') : t('Publish answer') }}</button></form>
                <p v-if="!questions.length" class="p-5 text-mute">{{ t("No one has asked anything yet.") }}</p>
            </div>
        </section>
        <section>
            <h2 class="mb-2 text-xl">{{ t("Reviews") }}</h2>
            <div class="card divide-y divide-line">
                <form v-for="r in reviews.data" :key="r.id" class="grid gap-2 p-4" @submit.prevent="router.post(`/seller/reviews/${r.id}/reply`, { reply: replies[r.id] }, opts)"><p class="flex flex-wrap items-center gap-2 text-sm text-mute"><Stars :value="r.rating" :size="14" />{{ r.user.name }}, {{ date(r.created_at) }}, <Link :href="`/product/${r.product.slug}`" class="link">{{ r.product.name }}</Link></p><p v-if="r.comment" class="whitespace-pre-line">{{ r.comment }}</p><textarea v-model="replies[r.id]" rows="2" class="input" :placeholder="t('Thank them or put something right')" :aria-label="t('Your reply')" /><button class="btn-line btn-sm justify-self-start">{{ t("Save reply") }}</button></form>
                <p v-if="!reviews.data.length" class="p-5 text-mute">{{ t("Reviews arrive after your first deliveries.") }}</p>
            </div>
            <Pager :data="reviews" />
        </section>
    </div>
</template>
