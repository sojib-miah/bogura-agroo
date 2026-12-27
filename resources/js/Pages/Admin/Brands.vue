<script setup>
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { img } from "../../lib/format";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";

defineProps({ brands: Object, filters: Object });
const { open, row, form, edit, save, remove } = useCrud("/admin/brands", { name: "", description: "", is_active: true, is_featured: false, meta_title: "", meta_description: "", logo: null });
</script>

<template>
    <PageHead title="Brands"><Search :filters="filters" placeholder="Brand name" /><button class="btn" @click="edit(null)"><Plus :size="18" />New brand</button></PageHead>
    <div class="table-box"><table>
        <thead><tr><th>Name</th><th class="text-right">Products</th><th>Featured</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody><tr v-for="b in brands.data" :key="b.id"><td><span class="flex items-center gap-3 font-semibold"><img v-if="b.logo" :src="img(b.logo)" alt="" class="h-8 w-14 object-contain" />{{ b.name }}</span></td><td class="num text-right">{{ b.products_count }}</td><td>{{ b.is_featured ? "Yes" : "" }}</td><td><Status :value="b.is_active ? 'active' : 'inactive'">{{ b.is_active ? "On" : "Off" }}</Status></td><td><div class="flex justify-end"><button class="icon-btn" :aria-label="`Edit ${b.name}`" @click="edit(b)"><Pencil :size="17" /></button><button class="icon-btn text-rani" :aria-label="`Delete ${b.name}`" @click="remove(b, b.name)"><Trash2 :size="17" /></button></div></td></tr></tbody>
    </table></div>
    <Pager :data="brands" />
    <Modal v-model="open" :title="row ? 'Edit brand' : 'New brand'">
        <form class="grid gap-4" @submit.prevent="save"><Field v-model="form.name" label="Name" required :error="form.errors.name" /><ImageField v-model="form.logo" label="Logo" :current="row?.logo" :error="form.errors.logo" /><Field v-model="form.description" label="Description" type="textarea" :error="form.errors.description" /><Field v-model="form.meta_title" label="Page title for search engines" :error="form.errors.meta_title" /><Field v-model="form.meta_description" label="Page description for search engines" :error="form.errors.meta_description" /><Field v-model="form.is_active" type="checkbox" label="Turned on" /><Field v-model="form.is_featured" type="checkbox" label="Show first on the home page" /><button class="btn" :disabled="form.processing">Save brand</button></form>
    </Modal>
</template>
