<script setup>
import { ref, computed, watch, onUnmounted } from "vue";

const props = defineProps({
    modelValue: {
        type: [File, Array, Object],
        default: null,
    },
    label: String,
    accept: { type: String, default: "" },
    multiple: { type: Boolean, default: false },
    error: String,
});

const emit = defineEmits(["update:modelValue"]);

const fileInput = ref(null);
const fileName = ref("");
const previewUrl = ref("");
const isDragging = ref(false);
const fileSize = ref("");

/* ---------- Cleanup preview URL to avoid memory leaks ---------- */
function revokePreview() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = "";
    }
}

onUnmounted(revokePreview);

/* ---------- Format file size ---------- */
function formatSize(bytes) {
    if (!bytes) return "";
    const units = ["B", "KB", "MB", "GB"];
    let i = 0;
    let size = bytes;
    while (size >= 1024 && i < units.length - 1) {
        size /= 1024;
        i++;
    }
    return `${size.toFixed(1)} ${units[i]}`;
}

/* ---------- Process files (shared by input + drop) ---------- */
function processFiles(files) {
    if (!files || !files.length) return;

    if (props.multiple) {
        const fileArray = Array.from(files);
        emit("update:modelValue", fileArray);
        fileName.value = fileArray.map((f) => f.name).join(", ");
        const totalSize = fileArray.reduce((sum, f) => sum + f.size, 0);
        fileSize.value = formatSize(totalSize);

        revokePreview();
        previewUrl.value =
            fileArray[0] && fileArray[0].type.startsWith("image/")
                ? URL.createObjectURL(fileArray[0])
                : "";
    } else {
        const file = files[0];
        emit("update:modelValue", file);
        fileName.value = file?.name || "";
        fileSize.value = file ? formatSize(file.size) : "";

        revokePreview();
        previewUrl.value =
            file && file.type.startsWith("image/")
                ? URL.createObjectURL(file)
                : "";
    }
}

function handleFileChange(event) {
    processFiles(event.target.files);
}

function handleDrop(event) {
    isDragging.value = false;
    processFiles(event.dataTransfer.files);
}

/* ---------- Trigger browse ---------- */
function triggerBrowse() {
    fileInput.value?.click();
}

/* ---------- Remove file ---------- */
function removeFile() {
    emit("update:modelValue", props.multiple ? [] : null);
    if (fileInput.value) fileInput.value.value = null;
    fileName.value = "";
    fileSize.value = "";
    revokePreview();
}

/* ---------- Drag events ---------- */
function onDragEnter() {
    isDragging.value = true;
}
function onDragLeave() {
    isDragging.value = false;
}

/* ---------- Sync if parent resets modelValue ---------- */
watch(
    () => props.modelValue,
    (val) => {
        if (!val || (Array.isArray(val) && val.length === 0)) {
            fileName.value = "";
            fileSize.value = "";
            revokePreview();
        }
    },
);

/* ---------- Has file ---------- */
const hasFile = computed(() => fileName.value.length > 0);
</script>

<template>
    <div>
        <!-- Label -->
        <label
            v-if="label"
            class="form-label text-sm font-medium text-gray-700 dark:text-gray-200 mb-1.5 block"
        >
            {{ label }}
        </label>

        <!-- Dropzone -->
        <div
            class="relative rounded-lg border-2 border-dashed transition-all duration-200 cursor-pointer bg-white dark:bg-gray-800"
            :class="[
                isDragging
                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30 dark:border-indigo-400'
                    : 'border-gray-300 dark:border-gray-600 hover:border-indigo-400 dark:hover:border-indigo-500',
                error ? 'border-red-500 dark:border-red-500' : '',
            ]"
            @dragover.prevent
            @dragenter.prevent="onDragEnter"
            @dragleave.prevent="onDragLeave"
            @drop.prevent="handleDrop"
            @click="triggerBrowse"
            role="button"
            tabindex="0"
            :aria-label="label || 'Upload file'"
            @keydown.enter.prevent="triggerBrowse"
            @keydown.space.prevent="triggerBrowse"
        >
            <input
                ref="fileInput"
                type="file"
                class="hidden"
                :accept="accept"
                :multiple="multiple"
                @change="handleFileChange"
            />

            <div class="p-4 sm:p-6 text-center">
                <!-- No file: upload prompt -->
                <template v-if="!hasFile">
                    <div
                        class="flex flex-col items-center gap-2 text-gray-500 dark:text-gray-400"
                    >
                        <div
                            class="h-12 w-12 rounded-full bg-indigo-50 dark:bg-indigo-900/50 flex items-center justify-center"
                        >
                            <i
                                class="fa-solid fa-cloud-arrow-up text-indigo-600 dark:text-indigo-400 text-lg"
                            ></i>
                        </div>
                        <p class="text-sm">
                            <span
                                class="font-medium text-indigo-600 dark:text-indigo-400 underline underline-offset-2"
                            >
                                Click to browse
                            </span>
                            <span class="hidden sm:inline">
                                or drag &amp; drop
                            </span>
                        </p>
                        <p
                            v-if="accept"
                            class="text-xs text-gray-400 dark:text-gray-500"
                        >
                            Accepted: {{ accept }}
                        </p>
                    </div>
                </template>

                <!-- File selected -->
                <template v-else>
                    <div class="flex items-center gap-3 text-left">
                        <!-- Preview -->
                        <div
                            v-if="previewUrl"
                            class="h-16 w-16 sm:h-20 sm:w-20 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-600 bg-gray-100 dark:bg-gray-700 shrink-0"
                        >
                            <img
                                :src="previewUrl"
                                alt="Preview"
                                class="w-full h-full object-cover"
                            />
                        </div>
                        <div
                            v-else
                            class="h-16 w-16 sm:h-20 sm:w-20 rounded-lg border border-gray-200 dark:border-gray-600 bg-indigo-50 dark:bg-indigo-900/40 flex items-center justify-center shrink-0"
                        >
                            <i
                                class="fa-solid fa-file text-indigo-600 dark:text-indigo-300 text-2xl"
                            ></i>
                        </div>

                        <!-- File info -->
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-sm font-medium text-gray-800 dark:text-gray-100 truncate"
                            >
                                {{ fileName }}
                            </p>
                            <p
                                v-if="fileSize"
                                class="text-xs text-gray-500 dark:text-gray-400 mt-0.5"
                            >
                                {{ fileSize }}
                            </p>
                        </div>

                        <!-- Remove button -->
                        <button
                            type="button"
                            @click.stop="removeFile"
                            class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 dark:hover:bg-red-900/60 transition shrink-0"
                            aria-label="Remove file"
                            title="Remove"
                        >
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Error -->
        <p
            v-if="error"
            class="text-red-600 dark:text-red-400 text-sm mt-1.5 flex items-center gap-1"
        >
            <i class="fa-solid fa-circle-exclamation text-xs"></i>
            {{ error }}
        </p>
    </div>
</template>

<style scoped>
[role="button"]:focus-visible {
    outline: 2px solid #6366f1;
    outline-offset: 2px;
}
/*
import FileInput from "@/Shared/FileInput.vue";
<FileInput
  v-model="form.avatar"
  label="Profile Picture"
  accept="image/*"
  :multiple="false"
  :error="form.errors.avatar"
/>
*/
</style>
