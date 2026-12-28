<script setup>
import { computed, ref, useId } from "vue";
import { Eye, EyeOff } from "@lucide/vue";

defineOptions({ inheritAttrs: false });
const model = defineModel();
const props = defineProps({
    label: String,
    type: { type: String, default: "text" },
    error: String,
    hint: String,
    // An array of strings, or of [value, label] pairs, or { group: [...] }
    options: [Array, Object],
    rows: { type: Number, default: 3 },
    suffix: String,
});
const id = useId();
const shown = ref(false);
const pairs = (list) => list.map((o) => (Array.isArray(o) ? o : [o, o]));
const groups = computed(() => (Array.isArray(props.options) ? null : Object.entries(props.options ?? {})));
const described = computed(() => (props.error || props.hint ? `${id}-note` : undefined));
</script>

<template>
    <!-- Layout classes go on the wrapper; everything else goes on the control -->
    <div class="min-w-0" :class="$attrs.class">
        <label v-if="type === 'checkbox'" class="flex items-start gap-2.5 py-1">
            <input v-model="model" type="checkbox" class="mt-0.5" v-bind="{ ...$attrs, class: undefined }" :aria-describedby="described" />
            <span>
                <span class="font-medium">{{ label }}</span>
                <span v-if="hint" :id="`${id}-note`" class="block text-sm text-mute">{{ hint }}</span>
            </span>
        </label>
        <template v-else>
            <label v-if="label" :for="id" class="mb-1.5 block font-medium">
                {{ label }}<span v-if="'required' in $attrs" class="text-rani" aria-hidden="true"> *</span>
            </label>
            <textarea v-if="type === 'textarea'" :id="id" v-model="model" :rows="rows" class="input" v-bind="{ ...$attrs, class: undefined }" :aria-invalid="!!error" :aria-describedby="described" />
            <select v-else-if="type === 'select'" :id="id" v-model="model" class="input" v-bind="{ ...$attrs, class: undefined }" :aria-invalid="!!error" :aria-describedby="described">
                <slot />
                <template v-if="groups">
                    <optgroup v-for="[name, list] in groups" :key="name" :label="name">
                        <option v-for="[value, text] in pairs(list)" :key="value" :value="value">{{ text }}</option>
                    </optgroup>
                </template>
                <template v-else>
                    <option v-for="[value, text] in pairs(options)" :key="value" :value="value">{{ text }}</option>
                </template>
            </select>
            <div v-else class="relative">
                <input :id="id" v-model="model" :type="type === 'password' && shown ? 'text' : type" :step="type === 'number' ? 'any' : undefined" class="input" :class="{ 'pr-12': suffix || type === 'password' }" v-bind="{ ...$attrs, class: undefined }" :aria-invalid="!!error" :aria-describedby="described" />
                <span v-if="suffix" class="pointer-events-none absolute inset-y-0 right-3.5 grid place-items-center text-mute">{{ suffix }}</span>
                <button v-if="type === 'password'" type="button" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-mute" :aria-label="shown ? t('Hide password') : t('Show password')" @click="shown = !shown">
                    <component :is="shown ? EyeOff : Eye" :size="18" />
                </button>
            </div>
        </template>
        <p v-if="error" :id="`${id}-note`" class="mt-1.5 text-sm font-medium text-rani" role="alert">{{ error }}</p>
        <p v-else-if="hint && type !== 'checkbox'" :id="`${id}-note`" class="mt-1.5 text-sm text-mute">{{ hint }}</p>
    </div>
</template>
