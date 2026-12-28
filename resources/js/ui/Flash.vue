<script setup>
import { watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import { CircleAlert, CircleCheck, X } from "@lucide/vue";
import { note, toast } from "../lib/toast";

const page = usePage();
watch(() => page.props.flash, (f) => {
    if (f?.error || f?.status) toast(f.error || f.status, !!f.error);
}, { immediate: true });
</script>

<template>
    <div class="no-print pointer-events-none fixed inset-x-4 bottom-20 z-50 grid justify-items-center sm:bottom-6" aria-live="polite">
        <Transition enter-from-class="translate-y-3 opacity-0" leave-to-class="translate-y-3 opacity-0">
            <div v-if="note" class="pointer-events-auto flex items-center gap-2.5 rounded-xl bg-ink py-1 pr-1 pl-4 font-medium text-bg shadow-xl transition duration-200">
                <component :is="note.bad ? CircleAlert : CircleCheck" :size="20" class="shrink-0" />
                {{ note.text }}
                <button class="grid size-10 shrink-0 place-items-center" :aria-label="t('Dismiss')" @click="note = null"><X :size="16" /></button>
            </div>
        </Transition>
    </div>
</template>
