<script setup>
import { roleName } from "../../lib/format";
import { computed } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { lang, num, t } from "../../lib/i18n";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";

const props = defineProps({ roles: Array, permissions: Array, core: Array });
const me = usePage().props.auth.user;
const may = (p) => me.super || me.can.includes(p);
const { open, row, form, edit, save, remove } = useCrud("/admin/roles", { name: "", permissions: [] });
const start = (r) => { edit(r); form.permissions = r?.permissions.map((p) => p.name) ?? []; };
const perm = useCrud("/admin/permissions", { name: "" });
const groups = computed(() => Object.groupBy(props.permissions, (p) => p.name.split(" ").slice(1).join(" ") || "other"));
// "view orders" reads "orders view" in Bangla word order; permissions added by hand show as typed
const can = (name) => {
    const [act, ...what] = name.split(" ");
    return lang === "bn" && what.length ? `${t(what.join(" "))} ${t(act)}` : name;
};
const all = (list) => list.every((p) => form.permissions.includes(p.name));
const toggle = (list) => {
    const names = list.map((p) => p.name);
    form.permissions = all(list) ? form.permissions.filter((n) => !names.includes(n)) : [...new Set([...form.permissions, ...names])];
};
</script>

<template>
    <PageHead :title="t('Roles and permissions')"><button v-if="may('create roles')" class="btn" @click="start(null)"><Plus :size="18" />{{ t("New role") }}</button></PageHead>
    <div class="table-box"><table><thead><tr><th>{{ t("Role") }}</th><th class="text-right">{{ t("People") }}</th><th>{{ t("Can do") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead><tbody><tr v-for="r in roles" :key="r.id"><td><b>{{ roleName(r.name) }}</b></td><td class="num text-right">{{ num(r.users_count) }}</td><td class="text-mute">{{ r.name === "sup_admin" ? t('Everything') : r.permissions.length ? t(':permissions permissions', { permissions: r.permissions.length }) : t('Only their own account or shop') }}</td><td><div v-if="r.name !== 'sup_admin'" class="flex justify-end"><button v-if="may('edit roles')" class="icon-btn" :aria-label="t('Edit :name', { name: roleName(r.name) })" @click="start(r)"><Pencil :size="17" /></button><button v-if="may('delete roles') && !core.includes(r.name)" class="icon-btn text-rani" :aria-label="t('Delete :name', { name: roleName(r.name) })" @click="remove(r, r.name)"><Trash2 :size="17" /></button></div></td></tr></tbody></table></div>
    <div class="mt-8 mb-3 flex items-center gap-3"><h2 class="mr-auto text-2xl">{{ t("Permissions") }}</h2><button v-if="may('create permissions')" class="btn-line" @click="perm.edit(null)"><Plus :size="18" />{{ t("New permission") }}</button></div>
    <div class="flex flex-wrap gap-2"><span v-for="p in permissions" :key="p.id" class="inline-flex items-center rounded-lg border border-line bg-card pl-3">{{ can(p.name) }}<button v-if="may('edit permissions')" class="grid size-9 place-items-center" :aria-label="t('Rename :name', { name: can(p.name) })" @click="perm.edit(p)"><Pencil :size="14" /></button><button v-if="may('delete permissions')" class="grid size-9 place-items-center text-rani" :aria-label="t('Delete :name', { name: can(p.name) })" @click="perm.remove(p, p.name)"><Trash2 :size="14" /></button></span></div>
    <Modal v-model="open" :title="row ? t('Edit :name', { name: roleName(row.name) }) : t('New role')" wide>
        <form class="grid gap-4" @submit.prevent="save">
            <Field v-model="form.name" :label="t('Name')" required :disabled="row && core.includes(row.name)" :error="form.errors.name" />
            <p class="text-mute">{{ t("A role needs “access admin” to open this panel.") }}</p>
            <button type="button" class="btn-line btn-sm justify-self-start" @click="toggle(permissions)">{{ all(permissions) ? t('Clear all') : t('Select all') }}</button>
            <div class="grid gap-3 sm:grid-cols-2"><fieldset v-for="(list, name) in groups" :key="name" class="rounded-xl border border-line px-4 pb-2"><legend class="px-1"><label class="flex items-center gap-2 font-semibold capitalize"><input type="checkbox" :checked="all(list)" @change="toggle(list)" />{{ t(name) }}</label></legend><label v-for="p in list" :key="p.id" class="flex min-h-8 items-center gap-2"><input v-model="form.permissions" type="checkbox" :value="p.name" />{{ can(p.name) }}</label></fieldset></div>
            <button class="btn" :disabled="form.processing">{{ t("Save role") }}</button>
        </form>
    </Modal>
    <Modal v-model="perm.open.value" :title="perm.row.value ? t('Rename permission') : t('New permission')"><form class="grid gap-4" @submit.prevent="perm.save"><Field v-model="perm.form.name" :label="t('Name')" required :hint="t('The site looks permissions up by name, so renaming a built-in one switches it off.')" :error="perm.form.errors.name" /><button class="btn" :disabled="perm.form.processing">{{ t("Save permission") }}</button></form></Modal>
</template>
