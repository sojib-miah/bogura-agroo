<script setup>
import { useForm } from "@inertiajs/vue3";
import { route } from "ziggy-js";
import TextInput from "@/Shared/TextInput.vue";
import SelectInput from "@/Shared/SelectInput.vue";
import FileInput from "@/Shared/FileInput.vue";

const props = defineProps({
    category: Object,
    parents: Array,
});

const emit = defineEmits(["close"]);

const isEdit = !!props.category;

const form = useForm({
    name: props.category?.name || "",
    description: props.category?.description || "",
    icon: props.category?.icon || "",
    parent_id: props.category?.parent_id || "",
    sort_order: props.category?.sort_order || 0,
    is_active: props.category?.is_active ?? true,
    is_featured: props.category?.is_featured ?? false,
    image: null,
    meta_title: props.category?.meta_title || "",
    meta_description: props.category?.meta_description || "",
});

function submit() {
    if (isEdit) {
        form.put(route("admin.categories.update", props.category.id), {
            onSuccess: () => emit("close"),
            forceFormData: true,
        });
    } else {
        form.post(route("admin.categories.store"), {
            onSuccess: () => emit("close"),
            forceFormData: true,
        });
    }
}
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
        @click.self="emit('close')"
    >
        <div
            class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
        >
            <div
                class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-gray-700"
            >
                <h3 class="text-lg font-bold text-gray-800 dark:text-gray-100">
                    {{ isEdit ? "Edit Category" : "Create Category" }}
                </h3>
                <button
                    @click="emit('close')"
                    class="h-8 w-8 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form @submit.prevent="submit" class="p-5 space-y-4">
                <TextInput
                    label="Name"
                    v-model="form.name"
                    :error="form.errors.name"
                    placeholder="Category name"
                    required
                />

                <div>
                    <label
                        class="form-label text-sm font-medium text-gray-700 dark:text-gray-200"
                        >Description</label
                    >
                    <textarea
                        v-model="form.description"
                        rows="2"
                        class="form-textarea text-sm"
                        placeholder="Short description"
                    ></textarea>
                    <p
                        v-if="form.errors.description"
                        class="text-red-600 text-sm mt-1"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>

                <TextInput
                    label="Icon (Font Awesome class)"
                    v-model="form.icon"
                    :error="form.errors.icon"
                    placeholder="fa-solid fa-tag"
                    hint="e.g. fa-solid fa-microchip"
                />

                <SelectInput
                    v-model="form.parent_id"
                    :options="parents"
                    label="Parent Category"
                    placeholder="None (root category)"
                    :error="form.errors.parent_id"
                />

                <TextInput
                    type="number"
                    label="Sort Order"
                    v-model="form.sort_order"
                    :error="form.errors.sort_order"
                    placeholder="0"
                />

                <FileInput
                    v-model="form.image"
                    label="Image"
                    accept="image/*"
                    :error="form.errors.image"
                    hint="Max 2MB"
                />

                <div class="flex items-center gap-4">
                    <label
                        class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer"
                    >
                        <input
                            type="checkbox"
                            v-model="form.is_active"
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                        />
                        Active
                    </label>
                    <label
                        class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer"
                    >
                        <input
                            type="checkbox"
                            v-model="form.is_featured"
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                        />
                        Featured
                    </label>
                </div>

                <details
                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-3"
                >
                    <summary
                        class="text-sm font-semibold text-gray-700 dark:text-gray-300 cursor-pointer"
                    >
                        SEO (optional)
                    </summary>
                    <div class="mt-3 space-y-3">
                        <TextInput
                            label="Meta Title"
                            v-model="form.meta_title"
                            :error="form.errors.meta_title"
                            placeholder="Meta title"
                        />
                        <div>
                            <label
                                class="form-label text-sm font-medium text-gray-700 dark:text-gray-200"
                                >Meta Description</label
                            >
                            <textarea
                                v-model="form.meta_description"
                                rows="2"
                                class="form-textarea text-sm"
                            ></textarea>
                        </div>
                    </div>
                </details>

                <div class="flex flex-wrap gap-2 pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold text-white shadow-sm transition active:scale-[0.98] disabled:opacity-60"
                        :class="
                            isEdit
                                ? 'bg-yellow-500 hover:bg-yellow-600'
                                : 'bg-indigo-600 hover:bg-indigo-700'
                        "
                    >
                        <i
                            class="fa-solid"
                            :class="
                                form.processing
                                    ? 'fa-spinner fa-spin'
                                    : isEdit
                                      ? 'fa-check'
                                      : 'fa-plus'
                            "
                        ></i>
                        {{
                            form.processing
                                ? "Saving..."
                                : isEdit
                                  ? "Update"
                                  : "Create"
                        }}
                    </button>
                    <button
                        type="button"
                        @click="emit('close')"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 transition"
                    >
                        <i class="fa-solid fa-xmark"></i>
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
