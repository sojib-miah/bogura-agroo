<script setup>
import { onMounted, ref, watch } from "vue";
import { X } from "@lucide/vue";

const open = defineModel({ type: Boolean });
defineProps({ title: String, wide: Boolean });
const box = ref(null);
// The native dialog brings focus trapping, Escape and the backdrop for free
watch(open, (v) => (v ? box.value.showModal() : box.value.close()), { flush: "post" });
// Under a v-if it can be created already open, which the watcher does not see
onMounted(() => open.value && box.value.showModal());
</script>

<template>
    <dialog ref="box" class="m-auto w-[calc(100%-2rem)] rounded-2xl bg-card p-0 text-ink backdrop:bg-black/50" :class="wide ? 'max-w-3xl' : 'max-w-lg'" @close="open = false" @mousedown.self="open = false">
        <div class="flex items-center justify-between border-b border-line py-3 pr-2 pl-5">
            <h2 class="text-xl">{{ title }}</h2>
            <button type="button" class="icon-btn" :aria-label="t('Close')" @click="open = false"><X :size="20" /></button>
        </div>
        <div v-if="open" class="p-5"><slot /></div>
    </dialog>
</template>
