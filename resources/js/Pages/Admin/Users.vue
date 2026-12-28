<script setup>
import { usePage } from "@inertiajs/vue3";
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { date, roleName } from "../../lib/format";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";
import Tabs from "../../ui/Tabs.vue";
import { t } from "../../lib/i18n";

defineProps({ users: Object, roles: Array, filters: Object });
const me = usePage().props.auth.user;
const may = (p) => me.super || me.can.includes(p);
const { open, row, form, edit, save, remove } = useCrud("/admin/users", { name: "", email: "", phone: "", password: "", role: "user", is_active: true });
const start = (u) => { edit(u); form.role = u?.roles[0]?.name ?? "user"; };
</script>

<template>
    <PageHead :title="t('Users')"><Search :filters="filters" :placeholder="t('Name, email or phone')" /><button v-if="may('create users')" class="btn" @click="start(null)"><Plus :size="18" />{{ t("New user") }}</button></PageHead>
    <Tabs name="role" :value="filters.role" :q="filters.q" class="mb-3" :tabs="[['', t('Everyone')], ...roles.map((r) => [r, roleName(r)])]" />
    <div class="table-box"><table>
        <thead><tr><th>{{ t("Name") }}</th><th>{{ t("Email and phone") }}</th><th>{{ t("Role") }}</th><th class="text-right">{{ t("Orders") }}</th><th>{{ t("Joined") }}</th><th>{{ t("Status") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="u in users.data" :key="u.id"><td><b>{{ u.name }}</b><span v-if="u.vendor" class="block text-mute">{{ u.vendor.shop_name }}</span></td><td class="num">{{ u.email }}<span class="block text-mute">{{ u.phone }}</span></td><td>{{ u.roles.map((r) => roleName(r.name)).join(", ") }}</td><td class="num text-right">{{ num(u.orders_count) }}</td><td class="whitespace-nowrap">{{ date(u.created_at) }}</td><td><Status :value="u.is_active ? 'active' : 'suspended'">{{ u.is_active ? t('Active') : t('Blocked') }}</Status></td><td><div class="flex justify-end"><button v-if="may('edit users')" class="icon-btn" :aria-label="t('Edit :name', { name: u.name })" @click="start(u)"><Pencil :size="17" /></button><button v-if="may('delete users') && u.id !== me.id" class="icon-btn text-rani" :aria-label="t('Delete :name', { name: u.name })" @click="remove(u, u.name)"><Trash2 :size="17" /></button></div></td></tr></tbody>
    </table></div>
    <Pager :data="users" />
    <Modal v-model="open" :title="row ? t('Edit user') : t('New user')">
        <form class="grid gap-4" autocomplete="off" @submit.prevent="save"><Field v-model="form.name" :label="t('Name')" required :error="form.errors.name" /><Field v-model="form.email" :label="t('Email')" type="email" :error="form.errors.email" /><Field v-model="form.phone" :label="t('Phone number')" :error="form.errors.phone" /><Field v-model="form.password" :label="row ? t('New password') : t('Password')" type="password" :required="!row" autocomplete="new-password" :hint="row ? t('Leave empty to keep the old one.') : t('At least 6 characters')" :error="form.errors.password" /><Field v-model="form.role" :label="t('Role')" type="select" :options="roles.map((r) => [r, roleName(r)])" :error="form.errors.role" /><Field v-model="form.is_active" type="checkbox" :label="t('Can log in')" /><button class="btn" :disabled="form.processing">{{ t("Save user") }}</button></form>
    </Modal>
</template>
