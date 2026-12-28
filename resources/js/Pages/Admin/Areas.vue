<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { ChevronRight, MapPin, Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { lang, learn, num, t } from "../../lib/i18n";
import Empty from "../../ui/Empty.vue";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Search from "../../ui/Search.vue";

const props = defineProps({ at: Object, line: Array, type: String, kinds: Array, rows: Array, totals: Object, parents: [Array, Object], filters: Object });

// kind: [one, many, add, edit]
const words = {
    division: [t("Division"), t("Divisions"), t("Add division"), t("Edit division")], district: [t("District"), t("Districts"), t("Add district"), t("Edit district")],
    upazila: [t("Upazila"), t("Upazilas"), t("Add upazila"), t("Edit upazila")], union: [t("Union"), t("Unions"), t("Add union"), t("Edit union")],
    city: [t("City corporation"), t("City corporations"), t("Add city corporation"), t("Edit city corporation")], pouroshova: [t("Pouroshova"), t("Pouroshovas"), t("Add pouroshova"), t("Edit pouroshova")],
};
const holds = { division: "district", district: "upazila", upazila: "union" };
const inside = { division: t("Division it is in"), district: t("District it is in"), upazila: t("Upazila it is in") };
const holder = { district: "division", upazila: "district", city: "district", pouroshova: "district", union: "upazila" };

const { open, row, form, edit, save, remove } = useCrud("/admin/areas", { type: "", parent_id: "", name: "", bn_name: "", wards: 9 },
    (f) => ["division", "district"].includes(f.type) && learn(f.name, f.bn_name));
const add = () => { edit(null); Object.assign(form, { type: props.type, parent_id: props.at?.id ?? "" }); };
const kind = computed(() => form.type || props.type);
const warded = (type) => !holds[type];
const label = (a) => (lang === "bn" ? a.bn_name : a.name);
const other = (a) => (lang === "bn" ? a.name : a.bn_name);
const href = (id, type) => `/admin/areas?in=${id}${type ? `&type=${type}` : ""}`;
</script>

<template>
    <PageHead :title="t('Areas')"><Search :key="filters.q" :filters="filters" :placeholder="t('Find any area')" /><button v-if="type" class="btn" @click="add"><Plus :size="18" />{{ words[type][2] }}</button></PageHead>

    <dl class="mb-5 grid grid-cols-3 gap-2 sm:grid-cols-6">
        <div v-for="(w, k) in words" :key="k" class="card flex flex-col-reverse justify-end px-3 py-2.5"><dt class="text-sm leading-tight text-mute">{{ w[1] }}</dt><dd class="num font-sign text-xl font-bold">{{ num(totals[k] ?? 0) }}</dd></div>
    </dl>

    <nav v-if="type" class="mb-3 flex flex-wrap items-center gap-x-1.5 gap-y-1 font-medium" :aria-label="t('Where you are')">
        <Link href="/admin/areas" class="inline-flex min-h-9 items-center gap-1.5" :class="at ? 'link' : ''"><MapPin :size="17" />{{ t("Bangladesh") }}</Link>
        <template v-for="(a, i) in line" :key="a.id"><ChevronRight :size="16" class="text-mute" /><Link v-if="i < line.length - 1" :href="href(a.id)" class="link">{{ a.label }}</Link><b v-else aria-current="page">{{ a.label }}</b></template>
    </nav>
    <p v-else class="mb-3 text-mute">{{ t("Results for “:q”", { q: filters.q }) }} <Link href="/admin/areas" class="link">{{ t("Clear search") }}</Link></p>

    <nav v-if="kinds.length > 1" class="no-bar -mx-1 mb-3 flex gap-1.5 overflow-x-auto p-1">
        <Link v-for="[k, n] in kinds" :key="k" :href="href(at.id, k)" preserve-scroll class="chip" :class="{ 'chip-on': k === type }">{{ words[k][1] }} <span class="num opacity-75">{{ num(n) }}</span></Link>
    </nav>

    <div v-if="rows.length" class="table-box"><table>
        <thead><tr><th>{{ type ? words[type][0] : t("Name") }}</th><th v-if="!type">{{ t("Kind") }}</th><th class="text-right">{{ type ? (warded(type) ? t("Wards") : words[holds[type]][1]) : t("Wards") }}</th><th v-if="type" class="text-right">{{ t("Shops") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="a in rows" :key="a.id">
            <td><component :is="warded(a.type) ? 'span' : Link" :href="warded(a.type) ? undefined : href(a.id)" class="font-semibold" :class="{ link: !warded(a.type) }">{{ label(a) }}</component><span class="block text-mute">{{ other(a) }}</span></td>
            <td v-if="!type">{{ words[a.type][0] }}<Link v-if="a.parent_id" :href="href(a.parent_id, a.type)" class="link block font-normal!">{{ a.where }}</Link></td>
            <td class="num text-right">{{ warded(a.type) ? num(a.wards) : type ? num(a.inside) : "–" }}</td>
            <td v-if="type" class="num text-right">{{ num(a.shops) }}</td>
            <td><div class="flex justify-end"><button class="icon-btn" :aria-label="t('Edit :name', { name: label(a) })" @click="edit(a)"><Pencil :size="17" /></button><button class="icon-btn text-rani" :aria-label="t('Delete :name', { name: label(a) })" @click="remove(a, label(a))"><Trash2 :size="17" /></button></div></td>
        </tr></tbody>
    </table></div>
    <Empty v-else :title="type ? t('Nothing here yet') : t('No area found')"><button v-if="type" class="link" @click="add">{{ words[type][2] }}</button><template v-else>{{ t("Try another spelling, in English or Bangla.") }}</template></Empty>

    <Modal v-model="open" :title="words[kind]?.[row ? 3 : 2]">
        <form class="grid gap-4" @submit.prevent="save">
            <Field v-model="form.name" :label="t('Name in English')" required maxlength="100" :error="form.errors.name" />
            <Field v-model="form.bn_name" :label="t('Name in Bangla')" required maxlength="100" lang="bn" :error="form.errors.bn_name" />
            <Field v-if="warded(kind)" v-model="form.wards" :label="t('Number of wards')" type="number" step="1" min="1" max="255" required :hint="t('Sellers choose a ward from 1 up to this number.')" :error="form.errors.wards" />
            <Field v-if="holder[kind] && type" v-model="form.parent_id" :label="inside[holder[kind]]" type="select" required :options="parents" :error="form.errors.parent_id" />
            <p v-if="row?.shops" class="rounded-xl bg-leaf-soft p-3 text-sm">{{ t("Shops here get the new name or place too.") }}</p>
            <button class="btn" :disabled="form.processing">{{ t("Save area") }}</button>
        </form>
    </Modal>
</template>
