<script setup>
import { onUnmounted, ref, watch } from "vue";
import { ImagePlus } from "@lucide/vue";
import { img } from "../lib/format";

const model = defineModel();
const props = defineProps({ label: String, current: String, error: String, hint: String, wide: Boolean });
const preview = ref(null);
const free = () => preview.value && URL.revokeObjectURL(preview.value);

watch(model, (file) => {
    free();
    preview.value = file instanceof File ? URL.createObjectURL(file) : null;
});
onUnmounted(free);
</script>

<template>
    <div>
        <span class="mb-1.5 block font-medium">{{ label }}</span>
        <label class="grid cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-line bg-soft text-mute transition focus-within:border-leaf hover:border-leaf" :class="wide ? 'aspect-[4/1] w-full' : 'size-28'">
            <img v-if="preview || current" :src="preview || img(current)" alt="" class="size-full object-cover" />
            <span v-else class="grid place-items-center gap-1 text-sm"><ImagePlus :size="24" />{{ t("Choose") }}</span>
            <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" :aria-label="label" @change="model = $event.target.files[0] ?? null" />
        </label>
        <p v-if="error" class="mt-1.5 text-sm font-medium text-rani" role="alert">{{ error }}</p>
        <p v-else-if="hint" class="mt-1.5 text-sm text-mute">{{ hint }}</p>
    </div>
</template>
