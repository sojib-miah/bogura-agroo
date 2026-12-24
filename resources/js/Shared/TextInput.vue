<script setup>
import { ref, computed, useAttrs } from "vue";

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    label: String,
    modelValue: [String, Number],
    type: { type: String, default: "text" },
    placeholder: String,
    error: String,
    hint: String,
    icon: String,
});

const emit = defineEmits(["update:modelValue", "input"]);

const attrs = useAttrs();

const showPassword = ref(false);

function togglePassword() {
    showPassword.value = !showPassword.value;
}

function onInput(event) {
    const value = event.target.value;
    emit("update:modelValue", value);
    emit("input", value);
}

/* Compute input type */
const inputType = computed(() => {
    if (props.type === "password" && showPassword.value) return "text";
    return props.type;
});

/* Whether to show right-side padding for icons */
const hasRightIcon = computed(() => props.type === "password" || !!props.error);

/* Forward non-prop attrs to input (id, required, etc.) */
const inputAttrs = computed(() => {
    const { class: _class, ...rest } = attrs;
    return rest;
});
</script>

<template>
    <div :class="attrs.class" class="relative">
        <!-- Label -->
        <label
            v-if="label"
            :for="attrs.id"
            class="form-label font-robo text-sm font-medium text-gray-700 dark:text-gray-200"
        >
            {{ label }}
        </label>

        <div class="relative">
            <!-- Leading icon (optional) -->
            <div
                v-if="icon"
                class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-gray-500"
            >
                <i :class="icon" class="text-sm"></i>
            </div>

            <!-- Input -->
            <input
                :id="attrs.id"
                :type="inputType"
                :placeholder="placeholder"
                :value="modelValue"
                @input="onInput"
                v-bind="inputAttrs"
                class="form-input w-full rounded-lg border text-sm font-robo shadow-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                :class="[
                    icon ? 'pl-10' : '',
                    hasRightIcon ? 'pr-10' : '',
                    error
                        ? 'border-red-400 focus:ring-red-500 dark:border-red-500'
                        : 'border-gray-300 dark:border-gray-600',
                ]"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error ? `${attrs.id}-error` : undefined"
            />

            <!-- Password toggle -->
            <button
                v-if="type === 'password'"
                type="button"
                @click="togglePassword"
                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-700 dark:text-gray-500 dark:hover:text-gray-200 transition-colors"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                :title="showPassword ? 'Hide password' : 'Show password'"
            >
                <i
                    class="text-sm"
                    :class="
                        showPassword
                            ? 'fa-solid fa-eye-slash'
                            : 'fa-regular fa-eye'
                    "
                ></i>
            </button>

            <!-- Error icon (only when no password toggle — avoids overlap) -->
            <div
                v-else-if="error"
                class="absolute inset-y-0 right-0 px-3 flex items-center text-red-500 dark:text-red-400 pointer-events-none"
            >
                <i class="fa-solid fa-circle-exclamation text-sm"></i>
            </div>
        </div>

        <!-- Error message -->
        <p
            v-if="error"
            :id="attrs.id ? `${attrs.id}-error` : undefined"
            class="form-error text-red-600 dark:text-red-400 text-sm mt-1.5 flex items-center gap-1"
        >
            <i class="fa-solid fa-circle-exclamation text-xs"></i>
            {{ error }}
        </p>

        <!-- Hint (optional) -->
        <p
            v-else-if="hint"
            class="text-xs text-gray-500 dark:text-gray-400 mt-1.5"
        >
            {{ hint }}
        </p>
    </div>
</template>

<style>
/* 
import TextInput from "@/Shared/TextInput.vue";
<!-- Basic -->
<TextInput
    id="email"
    label="Email"
    type="email"
    v-model="form.email"
    :error="form.errors.email"
    placeholder="Email..."
    @input="form.errors.email = null"
/>

<!-- Password with toggle -->
<TextInput
    id="password"
    label="Password"
    type="password"
    v-model="form.password"
    :error="form.errors.password"
    placeholder="Enter password"
/>

<!-- With leading icon + hint -->
<TextInput
    id="email"
    label="Email"
    type="email"
    icon="fa-solid fa-envelope"
    hint="We'll never share your email."
    v-model="form.email"
    :error="form.errors.email"
    placeholder="you@example.com"
/>

<!-- With custom class -->
<TextInput
    v-model="form.name"
    label="Name"
    class="col-span-2"
/>

login/register/reset পেজে password strength indicator দরকার হলে
<!-- Add after TextInput -->
<div v-if="type === 'password' && modelValue" class="mt-2">
    <div class="h-1 w-full bg-gray-200 dark:bg-gray-700 rounded overflow-hidden">
        <div
            class="h-full transition-all duration-300"
            :class="{
                'w-1/4 bg-red-500': modelValue.length < 6,
                'w-2/4 bg-yellow-500': modelValue.length >= 6 && modelValue.length < 10,
                'w-3/4 bg-blue-500': modelValue.length >= 10 && modelValue.length < 14,
                'w-full bg-green-500': modelValue.length >= 14,
            }"
        ></div>
    </div>
</div>
*/
</style>
