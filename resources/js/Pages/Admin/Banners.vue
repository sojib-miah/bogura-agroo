<script setup>
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { img } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import Field from "../../ui/Field.vue";
import ImageField from "../../ui/ImageField.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Status from "../../ui/Status.vue";

defineProps({ banners: Array });
const { open, row, form, edit, save, remove } = useCrud("/admin/banners", { title: "", subtitle: "", link: "", sort_order: 0, is_active: true, image: null });
</script>

<template>
    <PageHead title="Banners"><button class="btn" @click="edit(null)"><Plus :size="18" />New banner</button></PageHead>
    <div v-if="banners.length" class="grid gap-3 sm:grid-cols-2"><article v-for="b in banners" :key="b.id" class="card overflow-hidden"><div class="aspect-[7/2] bg-[#0a3d2f]"><img v-if="b.image" :src="img(b.image)" alt="" class="size-full object-cover" /></div><div class="flex items-center gap-2 p-3 pl-4"><span class="min-w-0 flex-1"><b class="block truncate">{{ b.title }}</b><span class="block truncate text-sm text-mute">{{ b.link || "No link" }}</span></span><Status :value="b.is_active ? 'active' : 'inactive'">{{ b.is_active ? "On" : "Off" }}</Status><button class="icon-btn" :aria-label="`Edit ${b.title}`" @click="edit(b)"><Pencil :size="17" /></button><button class="icon-btn text-rani" :aria-label="`Delete ${b.title}`" @click="remove(b, b.title)"><Trash2 :size="17" /></button></div></article></div>
    <Empty v-else title="No banners"><p>Banners slide at the top of the home page, behind the shops.</p></Empty>
    <Modal v-model="open" :title="row ? 'Edit banner' : 'New banner'">
        <form class="grid gap-4" @submit.prevent="save"><ImageField v-model="form.image" label="Photo" wide :current="row?.image" hint="About 1600 × 600 pixels. Keep words out of the bottom part; the shops sit there. Without a photo, three products are shown." :error="form.errors.image" /><Field v-model="form.title" label="Title" required :error="form.errors.title" /><Field v-model="form.subtitle" label="Second line" :error="form.errors.subtitle" /><Field v-model="form.link" label="Opens" placeholder="/products?deals=1" :error="form.errors.link" /><Field v-model="form.sort_order" label="Position" type="number" :error="form.errors.sort_order" /><Field v-model="form.is_active" type="checkbox" label="Turned on" /><button class="btn" :disabled="form.processing">Save banner</button></form>
    </Modal>
</template>
