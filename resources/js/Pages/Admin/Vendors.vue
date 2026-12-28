<script setup>
import { computed, ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import { money, payName, pct } from "../../lib/format";
import { complain } from "../../lib/toast";
import Empty from "../../ui/Empty.vue";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Search from "../../ui/Search.vue";
import Status from "../../ui/Status.vue";
import Tabs from "../../ui/Tabs.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ vendors: Object, filters: Object, rate: Number });
const me = usePage().props.auth.user;
const may = (p) => me.super || me.can.includes(p);
const id = ref(null), open = ref(false);
const v = computed(() => props.vendors.data.find((x) => x.id === id.value));
const rate = useForm({ commission_rate: "" });
const money_ = useForm({ amount: "", note: "" });
const status = useForm({ status: "", status_note: "" });
const show = (x) => { id.value = x.id; rate.commission_rate = x.commission_rate === null ? "" : Number(x.commission_rate); money_.reset(); status.reset(); rate.clearErrors(); open.value = true; };
const opts = { preserveScroll: true, preserveState: true };
const set = (s) => { status.status = s; status.post(`/admin/vendors/${id.value}/status`, opts); };
const flag = (key, value) => router.post(`/admin/vendors/${id.value}/flags`, { [key]: value }, { ...opts, onError: complain });
const remove = () => confirm(t("Delete :shopname and all its products?", { shopname: v.value.shop_name })) && router.delete(`/admin/vendors/${id.value}`, { ...opts, onSuccess: () => (open.value = false) });
</script>

<template>
    <PageHead :title="t('Shops and commission')"><Search :filters="filters" :placeholder="t('Shop, district, email or phone')" /></PageHead>
    <p class="-mt-2 mb-3 text-mute">{{ t("Shops without their own rate pay the category rate, or the usual :rate.", { rate: pct($props.rate) }) }}</p>
    <Tabs :value="filters.status" :q="filters.q" class="mb-3" :tabs="[['', t('All')], ['pending', t('Waiting')], ['approved', t('Approved')], ['suspended', t('Suspended')], ['rejected', t('Rejected')]]" />
    <div v-if="vendors.data.length" class="table-box"><table>
        <thead><tr><th>{{ t("Shop") }}</th><th>{{ t("Owner") }}</th><th>{{ t("Status") }}</th><th class="text-right">{{ t("Commission") }}</th><th class="text-right">{{ t("Wallet") }}</th><th class="text-right">{{ t("Products") }}</th><th class="text-right">{{ t("Orders") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="x in vendors.data" :key="x.id"><td><b>{{ x.shop_name }}</b><span class="block text-mute">{{ t(x.district) }}</span></td><td>{{ x.user.name }}<span class="num block text-mute">{{ x.user.phone ?? x.user.email }}</span></td><td><Status :value="x.status" /></td><td class="num text-right font-bold">{{ x.commission_rate === null ? t('Usual') : pct(x.commission_rate) }}</td><td class="num text-right" :class="{ 'text-rani': x.balance < 0 }">{{ money(x.balance) }}</td><td class="num text-right">{{ num(x.products_count) }}</td><td class="num text-right">{{ num(x.orders_count) }}</td><td class="text-right"><button class="btn-line btn-sm" @click="show(x)">{{ t("Manage") }}</button></td></tr></tbody>
    </table></div>
    <Empty v-else :title="t('No shops here')" />
    <Pager :data="vendors" />

    <Modal v-if="v" v-model="open" :title="v.shop_name" wide>
        <div class="grid gap-6">
            <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2"><div v-for="[k, x] in [[t('Owner'), v.user.name], [t('Contact'), [v.phone ?? v.user.phone, v.email ?? v.user.email].filter(Boolean).join(', ')], [t('Address'), v.full_address], [t('National ID'), v.nid_number], [t('Trade licence'), v.trade_license], [t('TIN and BIN'), [v.tin_number, v.bin_number].filter(Boolean).join(', ')], [t('Payout'), v.payout_account && [payName(v.payout_method), v.payout_account, v.payout_name].filter(Boolean).join(', ')]]" :key="k" class="flex gap-2"><dt class="w-28 shrink-0 text-mute">{{ k }}</dt><dd class="wrap-anywhere">{{ x || t('Not given') }}</dd></div></dl>
            <section v-if="may('approve vendors')" class="border-t border-line pt-4"><p class="mb-2 flex items-center gap-2 font-semibold">{{ t("Status") }} <Status :value="v.status" /></p><Field v-model="status.status_note" :placeholder="t('Note for the shop (optional)')" :aria-label="t('Note for the shop')" :error="status.errors.status_note" /><div class="mt-2.5 flex flex-wrap gap-2"><button v-if="v.status !== 'approved'" class="btn btn-sm" @click="set('approved')">{{ t("Approve") }}</button><button v-if="v.status === 'approved'" class="btn-bad btn-sm" @click="set('suspended')">{{ t("Suspend") }}</button><button v-if="v.status === 'pending'" class="btn-bad btn-sm" @click="set('rejected')">{{ t("Reject") }}</button></div></section>
            <form v-if="may('manage commission')" class="border-t border-line pt-4" @submit.prevent="rate.post(`/admin/vendors/${v.id}/commission`, opts)"><div class="flex items-end gap-2.5"><Field v-model="rate.commission_rate" class="flex-1" :label="t('Commission for this shop')" type="number" suffix="%" :placeholder="t('Usual, :rate', { rate: $props.rate })" :error="rate.errors.commission_rate" /><button class="btn" :disabled="rate.processing">{{ t("Save rate") }}</button></div><p class="mt-1.5 text-sm text-mute">{{ t("Empty uses the category or usual rate. Orders already placed keep their old rate.") }}</p></form>
            <form v-if="may('manage withdrawals')" class="border-t border-line pt-4" @submit.prevent="money_.post(`/admin/vendors/${v.id}/adjust`, { ...opts, onSuccess: () => money_.reset() })"><p class="mb-2 font-semibold">{{ t("Wallet:") }} <span class="num">{{ money(v.balance) }}</span></p><div class="grid items-start gap-2.5 sm:grid-cols-[9rem_1fr_auto]"><Field v-model="money_.amount" type="number" :placeholder="t('Amount')" :aria-label="t('Amount')" required :error="money_.errors.amount" /><Field v-model="money_.note" :placeholder="t('Why, for example: commission paid in cash')" :aria-label="t('Reason')" required :error="money_.errors.note" /><button class="btn-line" :disabled="money_.processing">{{ t("Adjust") }}</button></div><p class="mt-1.5 text-sm text-mute">{{ t("Use a plus amount when the shop pays you or you owe it more, and a minus amount to take money out.") }}</p></form>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-line pt-4"><template v-if="may('edit vendors')"><Field :model-value="v.is_verified" type="checkbox" :label="t('Verified badge')" @update:model-value="(x) => flag('is_verified', x)" /><Field :model-value="v.is_featured" type="checkbox" :label="t('Show first on the home page')" @update:model-value="(x) => flag('is_featured', x)" /></template><button v-if="may('delete vendors')" class="btn-bad btn-sm ml-auto" @click="remove">{{ t("Delete shop") }}</button></div>
        </div>
    </Modal>
</template>
