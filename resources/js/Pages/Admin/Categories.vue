<script setup>
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { pct } from "../../lib/format";
import { icon, icons } from "../../lib/icons";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";

defineProps({ categories: Object, parents: Array, filters: Object, rate: Number });
const { open, row, form, edit, save, remove } = useCrud("/admin/categories", { name: "", description: "", icon: "tag", parent_id: "", sort_order: 0, commission_rate: "", is_active: true, is_featured: false, meta_title: "", meta_description: "", image: null });
</script>

<template>
    <PageHead :title="t('Categories')"><Search :filters="filters" :placeholder="t('Category name')" /><button class="btn" @click="edit(null)"><Plus :size="18" />{{ t("New category") }}</button></PageHead>
    <div class="table-box"><table>
        <thead><tr><th>{{ t("Name") }}</th><th>{{ t("Inside") }}</th><th class="text-right">{{ t("Commission") }}</th><th class="text-right">{{ t("Products") }}</th><th class="text-right">{{ t("Position") }}</th><th>{{ t("Status") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="c in categories.data" :key="c.id"><td><span class="flex items-center gap-2.5 font-semibold"><component :is="icon(c.icon)" :size="20" class="text-leaf" />{{ c.name }}</span></td><td>{{ c.parent?.name ?? "" }}</td><td class="num text-right">{{ c.commission_rate === null ? t('Usual') : pct(c.commission_rate) }}</td><td class="num text-right">{{ num(c.products_count) }}</td><td class="num text-right">{{ num(c.sort_order) }}</td><td><Status :value="c.is_active ? 'active' : 'inactive'">{{ c.is_active ? t('On') : t('Off') }}</Status></td><td><div class="flex justify-end"><button class="icon-btn" :aria-label="t('Edit :name', { name: c.name })" @click="edit(c)"><Pencil :size="17" /></button><button class="icon-btn text-rani" :aria-label="t('Delete :name', { name: c.name })" @click="remove(c, c.name)"><Trash2 :size="17" /></button></div></td></tr></tbody>
    </table></div>
    <Pager :data="categories" />
    <Modal v-model="open" :title="row ? t('Edit category') : t('New category')" wide>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <Field v-model="form.name" :label="t('Name')" required :error="form.errors.name" /><Field v-model="form.parent_id" :label="t('Inside')" type="select" :options="parents.filter((p) => p.id !== row?.id).map((p) => [p.id, p.name])" :error="form.errors.parent_id"><option value="">{{ t("Nothing, it is a main category") }}</option></Field>
            <Field v-model="form.commission_rate" :label="t('Commission for this category')" type="number" suffix="%" :placeholder="t('Usual, :rate', { rate: $props.rate })" :hint="t('A shop’s own rate wins over this.')" :error="form.errors.commission_rate" /><Field v-model="form.sort_order" :label="t('Position in the menu')" type="number" :hint="t('Smaller numbers come first.')" :error="form.errors.sort_order" />
            <fieldset class="sm:col-span-2"><legend class="mb-1.5 font-medium">{{ t("Icon") }}</legend><div class="flex flex-wrap gap-1.5"><label v-for="(glyph, name) in icons" :key="name" class="grid size-11 cursor-pointer place-items-center rounded-xl border-2 has-focus-visible:outline-3" :class="form.icon === name ? 'border-leaf bg-leaf-soft text-leaf' : 'border-line'"><input v-model="form.icon" type="radio" name="icon" :value="name" class="sr-only" :aria-label="name" /><component :is="glyph" :size="20" /></label></div></fieldset>
            <ImageField v-model="form.image" :label="t('Photo instead of the icon')" :current="row?.image" :error="form.errors.image" />
            <Field v-model="form.description" :label="t('Description')" type="textarea" :error="form.errors.description" />
            <Field v-model="form.meta_title" :label="t('Page title for search engines')" :error="form.errors.meta_title" /><Field v-model="form.meta_description" :label="t('Page description for search engines')" :error="form.errors.meta_description" />
            <Field v-model="form.is_active" type="checkbox" :label="t('Show it in the menu')" /><Field v-model="form.is_featured" type="checkbox" :label="t('Featured')" />
            <button class="btn sm:col-span-2" :disabled="form.processing">{{ t("Save category") }}</button>
        </form>
    </Modal>
</template>
