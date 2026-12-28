<script setup>
import { computed } from "vue";
import { Check } from "@lucide/vue";
import { dateTime } from "../lib/format";
import { t } from "../lib/i18n";

const props = defineProps({ order: Object });
const at = computed(() => ["pending", "processing", "shipped", "completed"].indexOf(props.order.status));
const steps = computed(() => [[t("Ordered"), props.order.created_at], [t("Packing"), null], [t("On the way"), props.order.shipped_at], [t("Delivered"), props.order.completed_at]]);
</script>

<template>
    <ol v-if="at >= 0" class="grid grid-cols-4 text-center">
        <li v-for="([label, when], i) in steps" :key="label" class="relative" :aria-current="i === at ? 'step' : undefined">
            <i v-if="i" class="absolute top-4 right-1/2 h-1 w-full -translate-y-1/2" :class="i <= at ? 'bg-leaf' : 'bg-line'" />
            <span class="relative mx-auto grid size-8 place-items-center rounded-full" :class="i <= at ? 'bg-leaf text-leaf-ink' : 'bg-line text-mute'"><Check v-if="i <= at" :size="17" /></span>
            <b class="mt-1.5 block text-sm">{{ label }}</b><span class="num block text-[13px] text-mute">{{ dateTime(when) }}</span>
        </li>
    </ol>
</template>
