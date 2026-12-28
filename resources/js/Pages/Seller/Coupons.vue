<script setup>
import { Pencil, Plus, Trash2 } from "@lucide/vue";
import { useCrud } from "../../lib/crud";
import { date, money, pct } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import Field from "../../ui/Field.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Status from "../../ui/Status.vue";

const props = defineProps({ coupons: Object, base: String });
const admin = props.base.startsWith("/admin");
const { open, row, form, edit, save, remove } = useCrud(props.base, { code: "", type: "percent", value: "", min_order: 0, max_discount: "", usage_limit: "", once_per_user: true, is_active: true, is_public: true, ends_at: "" });
const start = (c) => { edit(c); form.ends_at = c?.ends_at?.slice(0, 10) ?? ""; };
const over = (c) => !c.is_active || (c.ends_at && new Date(c.ends_at) < new Date());
</script>

<template>
    <PageHead :title="t('Coupons')"><button class="btn" @click="start(null)"><Plus :size="18" />{{ t("New coupon") }}</button></PageHead>
    <p class="-mt-2 mb-4 text-mute">{{ admin ? t('The platform pays for coupons made here. Shops still earn their full share.') : t('These work on your products only, and the discount comes out of your price.') }}</p>
    <div v-if="coupons.data.length" class="table-box"><table>
        <thead><tr><th>{{ t("Code") }}</th><th v-if="admin">{{ t("Paid by") }}</th><th>{{ t("Discount") }}</th><th>{{ t("Spend at least") }}</th><th>{{ t("Used") }}</th><th>{{ t("Ends") }}</th><th>{{ t("Status") }}</th><th><span class="sr-only">{{ t("Actions") }}</span></th></tr></thead>
        <tbody><tr v-for="c in coupons.data" :key="c.id"><td><b class="num">{{ c.code }}</b></td><td v-if="admin">{{ c.vendor?.shop_name ?? t('Platform') }}</td><td class="num">{{ c.type === "percent" ? pct(c.value) : money(c.value) }}<span v-if="c.max_discount && c.type === 'percent'" class="block text-mute">{{ t("up to :maxdiscount", { maxdiscount: money(c.max_discount) }) }}</span></td><td class="num">{{ money(c.min_order) }}</td><td class="num">{{ num(c.used_count) }}<template v-if="c.usage_limit"> {{ t("of :usagelimit", { usagelimit: c.usage_limit }) }}</template></td><td>{{ c.ends_at ? date(c.ends_at) : t('Never') }}</td><td><Status :value="over(c) ? 'inactive' : 'active'">{{ over(c) ? t('Off') : t('On') }}</Status></td><td><div class="flex justify-end"><button class="icon-btn" :aria-label="t('Edit :code', { code: c.code })" @click="start(c)"><Pencil :size="17" /></button><button class="icon-btn text-rani" :aria-label="t('Delete :code', { code: c.code })" @click="remove(c, c.code)"><Trash2 :size="17" /></button></div></td></tr></tbody>
    </table></div>
    <Empty v-else :title="t('No coupons yet')"><p>{{ t("Give people a reason to buy today.") }}</p></Empty>
    <Pager :data="coupons" />
    <Modal v-model="open" :title="row ? t('Edit coupon') : t('New coupon')">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <Field v-model="form.code" class="sm:col-span-2" :label="t('Code')" required placeholder="EID25" :error="form.errors.code" />
            <Field v-model="form.type" :label="t('Kind')" type="select" :options="[['percent', t('Percent off')], ['fixed', t('Taka off')]]" /><Field v-model="form.value" :label="t('Discount')" type="number" required :suffix="form.type === 'percent' ? '%' : '৳'" :error="form.errors.value" />
            <Field v-model="form.min_order" :label="t('Spend at least')" type="number" suffix="৳" :error="form.errors.min_order" /><Field v-if="form.type === 'percent'" v-model="form.max_discount" :label="t('Discount at most')" type="number" suffix="৳" :error="form.errors.max_discount" />
            <Field v-model="form.usage_limit" :label="t('Total uses')" type="number" :hint="t('Empty for no limit.')" :error="form.errors.usage_limit" /><Field v-model="form.ends_at" :label="t('Last day')" type="date" :hint="t('Empty to never end.')" :error="form.errors.ends_at" />
            <Field v-model="form.once_per_user" type="checkbox" :label="t('Once per customer')" /><Field v-model="form.is_active" type="checkbox" :label="t('Turned on')" /><Field v-model="form.is_public" class="sm:col-span-2" type="checkbox" :label="t('Show to customers as a voucher')" :hint="t('Off: only people you give the code to can use it.')" />
            <button class="btn sm:col-span-2" :disabled="form.processing">{{ t("Save coupon") }}</button>
        </form>
    </Modal>
</template>
