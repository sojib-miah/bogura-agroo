<script setup>
import { nextTick, onMounted, ref, watch } from "vue";
import { Link, useForm, usePoll } from "@inertiajs/vue3";
import { ArrowLeft, SendHorizontal } from "@lucide/vue";
import { dateTime, shade } from "../lib/format";
import Pic from "./Pic.vue";
import Empty from "./Empty.vue";

const props = defineProps({ threads: Array, messages: Array, active: Object, about: Object, base: String, empty: String });
const form = useForm({ body: "", product_id: props.about?.id ?? null });
const box = ref(null);
const bottom = () => nextTick(() => box.value && (box.value.scrollTop = box.value.scrollHeight));
watch(() => props.messages.at(-1)?.id, bottom);
onMounted(bottom);
usePoll(8000, { only: ["threads", "messages"] });
const send = () => form.body.trim() && !form.processing && form.post(`${props.base}/${props.active.key}`, { preserveScroll: true, preserveState: true, onSuccess: () => { form.body = ""; form.product_id = null; } });
</script>

<template>
    <Empty v-if="!threads.length && !active" :title="t('No messages yet')"><p>{{ empty }}</p></Empty>
    <div v-else class="card grid h-[calc(100dvh-20rem)] min-h-80 md:h-[calc(100dvh-17rem)] md:min-h-96 overflow-hidden md:grid-cols-[290px_1fr]">
        <nav class="overflow-y-auto border-line md:border-r" :class="{ 'max-md:hidden': active }" :aria-label="t('Conversations')">
            <Link v-for="x in threads" :key="x.key" :href="`${base}/${x.key}`" class="flex items-center gap-3 border-b border-line p-3 hover:bg-soft" :class="{ 'bg-leaf-soft': x.key === active?.key }">
                <span class="size-11 shrink-0 overflow-hidden rounded-full"><Pic v-if="x.image" :src="x.image" /><b v-else class="grid size-full place-items-center font-sign text-lg text-white" :style="{ background: shade(x.id) }">{{ x.name[0] }}</b></span>
                <span class="min-w-0 flex-1"><b class="block truncate">{{ x.name }}</b><span class="block truncate text-sm text-mute">{{ x.last }}</span></span>
                <b v-if="x.unread" class="num grid h-5 min-w-5 place-items-center rounded-full bg-rani px-1 text-xs text-card">{{ num(x.unread) }}</b>
            </Link>
        </nav>
        <section v-if="active" class="flex min-h-0 flex-col">
            <header class="flex items-center gap-2 border-b border-line px-3 py-2">
                <Link :href="base" class="icon-btn md:hidden!" :aria-label="t('All conversations')"><ArrowLeft :size="20" /></Link>
                <component :is="active.url ? Link : 'b'" :href="active.url || undefined" class="truncate px-1 py-1.5 font-sign text-lg font-bold">{{ active.name }}</component>
            </header>
            <div ref="box" class="flex flex-1 flex-col gap-2 overflow-y-auto p-4" aria-live="polite">
                <p v-if="!messages.length" class="m-auto max-w-xs text-center text-mute">{{ t("Say hello and ask about price, size or delivery.") }}</p>
                <div v-for="m in messages" :key="m.id" class="max-w-[82%] rounded-2xl px-3.5 py-2" :class="m.mine ? 'self-end rounded-br-sm bg-leaf text-leaf-ink' : 'self-start rounded-bl-sm bg-soft'">
                    <Link v-if="m.product" :href="`/product/${m.product.slug}`" class="mb-1 block text-sm font-semibold underline underline-offset-2">{{ m.product.name }}</Link>
                    <p class="wrap-anywhere whitespace-pre-line">{{ m.body }}</p>
                    <span class="num block text-right text-xs opacity-75">{{ dateTime(m.created_at) }}<template v-if="m.mine && m.seen">{{ t(", seen") }}</template></span>
                </div>
            </div>
            <form class="border-t border-line p-2.5" @submit.prevent="send">
                <p v-if="about && form.product_id" class="px-1 pb-1.5 text-sm text-mute">{{ t("About") }} <b>{{ about.name }}</b></p>
                <p v-if="form.errors.body" class="px-1 pb-1.5 text-sm font-medium text-rani" role="alert">{{ form.errors.body }}</p>
                <div class="flex items-end gap-2"><textarea v-model="form.body" rows="1" maxlength="2000" class="input max-h-32" :placeholder="t('Write a message')" :aria-label="t('Write a message')" @keydown.enter.exact.prevent="send" /><button class="btn px-3.5!" :disabled="form.processing || !form.body.trim()" :aria-label="t('Send')"><SendHorizontal :size="19" /></button></div>
            </form>
        </section>
        <p v-else class="m-auto text-mute max-md:hidden">{{ t("Choose a conversation.") }}</p>
    </div>
</template>
