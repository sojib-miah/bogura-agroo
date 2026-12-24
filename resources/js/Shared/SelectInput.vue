<script setup>
import Vue3Select from "vue3-select";
import "vue3-select/dist/vue3-select.css";
import "vue3-select/dist/style.css";
import { computed } from "vue";

const props = defineProps({
    modelValue: [String, Number, Array],
    options: { type: Array, default: () => [] },
    label: String,
    error: String,
    multiple: { type: Boolean, default: false },
    placeholder: { type: String, default: "Select…" },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);

/* ---------- Normalize options to { label, value } ---------- */
const formattedOptions = computed(() =>
    props.options.map((option) => {
        if (option.label && option.value) return option;
        if (option.title && option.id)
            return { label: option.title, value: option.id };
        return { label: option, value: option };
    }),
);

/* ---------- Convert raw value(s) → full object(s) ---------- */
const selectedOptions = computed(() => {
    if (props.multiple) {
        return formattedOptions.value.filter(
            (opt) =>
                Array.isArray(props.modelValue) &&
                props.modelValue.includes(opt.value),
        );
    }
    return (
        formattedOptions.value.find((opt) => opt.value === props.modelValue) ??
        null
    );
});

/* ---------- Emit only raw value(s) ---------- */
function update(value) {
    if (props.multiple) {
        emit(
            "update:modelValue",
            (value || []).map((item) => item.value),
        );
    } else {
        emit("update:modelValue", value?.value ?? null);
    }
}
</script>

<template>
    <div class="space-y-1.5">
        <!-- Label -->
        <label
            v-if="label"
            class="form-label font-robo text-sm font-medium text-gray-700 dark:text-gray-200"
        >
            {{ label }}
        </label>

        <!-- Select wrapper -->
        <div
            class="select-input"
            :class="{
                'select-error': error,
                'select-multi': multiple,
                'select-disabled': disabled,
            }"
        >
            <Vue3Select
                :options="formattedOptions"
                :multiple="multiple"
                :modelValue="selectedOptions"
                :placeholder="placeholder"
                :disabled="disabled"
                :close-on-select="!multiple"
                @update:modelValue="update"
                class="w-full"
                searchable
                clearable
            />
        </div>

        <!-- Error -->
        <p
            v-if="error"
            class="text-sm text-red-600 dark:text-red-400 flex items-center gap-1"
        >
            <i class="fa-solid fa-circle-exclamation text-xs"></i>
            {{ error }}
        </p>
    </div>
</template>

<style>
/* Base control */
.select-input .vs__dropdown-toggle {
    @apply w-full min-h-[42px] px-1 py-1 rounded-lg border border-gray-200 bg-white transition-all duration-200;
}
.select-input .vs__dropdown-toggle:hover {
    @apply border-gray-300;
}
.select-input .vs__open .vs__dropdown-toggle,
.select-input .vs__dropdown-toggle:focus-within {
    @apply border-indigo-500 ring-2 ring-indigo-500/20;
}

/* Selected option text */
.select-input .vs__selected {
    @apply text-gray-800 font-robo text-sm;
}

/* Placeholder */
.select-input .vs__search,
.select-input .vs__search:focus {
    @apply font-robo text-sm text-gray-800;
}
.select-input .vs__search::placeholder {
    @apply text-gray-400;
}

/* Arrow + clear icons */
.select-input .vs__open-indicator {
    @apply text-gray-400;
}
.select-input .vs__clear {
    @apply text-gray-400 hover:text-gray-600;
    fill: currentColor;
}

/* Dropdown menu */
.select-input .vs__dropdown-menu {
    @apply mt-1 rounded-lg border border-gray-200 bg-white shadow-lg py-1 z-50;
    max-height: 260px;
}
.select-input .vs__dropdown-option {
    @apply px-3 py-2 text-sm text-gray-700 font-robo;
}
.select-input .vs__dropdown-option--highlight {
    @apply bg-indigo-50 text-indigo-700;
}
.select-input .vs__dropdown-option--selected {
    @apply font-semibold;
}
.select-input .vs__no-options {
    @apply px-3 py-2 text-sm text-gray-400;
}

/* Multi-select chips */
.select-input.select-multi .vs__selected {
    @apply text-xs px-2 py-0.5 m-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100;
}
.select-input.select-multi .vs__selected-options {
    @apply gap-1 p-0.5;
}
.select-input.select-multi .vs__deselect {
    @apply text-indigo-500 hover:text-indigo-700;
}

/* Error state */
.select-input.select-error .vs__dropdown-toggle {
    @apply border-red-400;
}
.select-input.select-error .vs__dropdown-toggle:focus-within {
    @apply border-red-500 ring-red-500/20;
}

/* Disabled state */
.select-input.select-disabled .vs__dropdown-toggle {
    @apply bg-gray-100 cursor-not-allowed opacity-70;
}

/* ============================================
   DARK MODE
   ============================================ */
.dark .select-input .vs__dropdown-toggle {
    @apply bg-gray-800 border-gray-600;
}
.dark .select-input .vs__dropdown-toggle:hover {
    @apply border-gray-500;
}
.dark .select-input .vs__open .vs__dropdown-toggle,
.dark .select-input .vs__dropdown-toggle:focus-within {
    @apply border-indigo-400 ring-indigo-400/20;
}
.dark .select-input .vs__selected {
    @apply text-gray-100;
}
.dark .select-input .vs__search,
.dark .select-input .vs__search:focus {
    @apply text-gray-100;
}
.dark .select-input .vs__search::placeholder {
    @apply text-gray-500;
}
.dark .select-input .vs__open-indicator {
    @apply text-gray-400;
}
.dark .select-input .vs__clear {
    @apply text-gray-400 hover:text-gray-200;
}
.dark .select-input .vs__dropdown-menu {
    @apply bg-gray-800 border-gray-600;
}
.dark .select-input .vs__dropdown-option {
    @apply text-gray-200;
}
.dark .select-input .vs__dropdown-option--highlight {
    @apply bg-indigo-900/50 text-indigo-200;
}
.dark .select-input .vs__no-options {
    @apply text-gray-500;
}
.dark .select-input.select-multi .vs__selected {
    @apply bg-indigo-900/50 text-indigo-200 border-indigo-800;
}
.dark .select-input.select-multi .vs__deselect {
    @apply text-indigo-300 hover:text-indigo-100;
}
.dark .select-input.select-error .vs__dropdown-toggle {
    @apply border-red-500;
}
.dark .select-input.select-disabled .vs__dropdown-toggle {
    @apply bg-gray-900 opacity-60;
}

/*
<!-- Single select -->
import SelectInput from "@/Shared/SelectInput.vue";
<SelectInput
    v-model="form.parent_id"
    :options="allMenus"
    label="Parent Menu"
    placeholder="Select Parent Menu..."
    :error="form.errors.parent_id"
/>

<!-- Multiple select -->
<SelectInput
    v-model="form.permission_class"
    :options="allPermissions"
    label="Permissions"
    multiple
    placeholder="Select permissions..."
    :error="form.errors.permission_class"
/>
*/
</style>
