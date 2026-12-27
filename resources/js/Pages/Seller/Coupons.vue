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
    <PageHead title="Coupons"><button class="btn" @click="start(null)"><Plus :size="18" />New coupon</button></PageHead>
    <p class="-mt-2 mb-4 text-mute">{{ admin ? "The platform pays for coupons made here. Shops still earn their full share." : "These work on your products only, and the discount comes out of your price." }}</p>
    <div v-if="coupons.data.length" class="table-box"><table>
        <thead><tr><th>Code</th><th v-if="admin">Paid by</th><th>Discount</th><th>Spend at least</th><th>Used</th><th>Ends</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody><tr v-for="c in coupons.data" :key="c.id"><td><b class="num">{{ c.code }}</b></td><td v-if="admin">{{ c.vendor?.shop_name ?? "Platform" }}</td><td class="num">{{ c.type === "percent" ? pct(c.value) : money(c.value) }}<span v-if="c.max_discount && c.type === 'percent'" class="block text-mute">up to {{ money(c.max_discount) }}</span></td><td class="num">{{ money(c.min_order) }}</td><td class="num">{{ c.used_count }}<template v-if="c.usage_limit"> of {{ c.usage_limit }}</template></td><td>{{ c.ends_at ? date(c.ends_at) : "Never" }}</td><td><Status :value="over(c) ? 'inactive' : 'active'">{{ over(c) ? "Off" : "On" }}</Status></td><td><div class="flex justify-end"><button class="icon-btn" :aria-label="`Edit ${c.code}`" @click="start(c)"><Pencil :size="17" /></button><button class="icon-btn text-rani" :aria-label="`Delete ${c.code}`" @click="remove(c, c.code)"><Trash2 :size="17" /></button></div></td></tr></tbody>
    </table></div>
    <Empty v-else title="No coupons yet"><p>Give people a reason to buy today.</p></Empty>
    <Pager :data="coupons" />
    <Modal v-model="open" :title="row ? 'Edit coupon' : 'New coupon'">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
            <Field v-model="form.code" class="sm:col-span-2" label="Code" required placeholder="EID25" :error="form.errors.code" />
            <Field v-model="form.type" label="Kind" type="select" :options="[['percent', 'Percent off'], ['fixed', 'Taka off']]" /><Field v-model="form.value" label="Discount" type="number" required :suffix="form.type === 'percent' ? '%' : '৳'" :error="form.errors.value" />
            <Field v-model="form.min_order" label="Spend at least" type="number" suffix="৳" :error="form.errors.min_order" /><Field v-if="form.type === 'percent'" v-model="form.max_discount" label="Discount at most" type="number" suffix="৳" :error="form.errors.max_discount" />
            <Field v-model="form.usage_limit" label="Total uses" type="number" hint="Empty for no limit." :error="form.errors.usage_limit" /><Field v-model="form.ends_at" label="Last day" type="date" hint="Empty to never end." :error="form.errors.ends_at" />
            <Field v-model="form.once_per_user" type="checkbox" label="Once per customer" /><Field v-model="form.is_active" type="checkbox" label="Turned on" /><Field v-model="form.is_public" class="sm:col-span-2" type="checkbox" label="Show to customers as a voucher" hint="Off: only people you give the code to can use it." />
            <button class="btn sm:col-span-2" :disabled="form.processing">Save coupon</button>
        </form>
    </Modal>
</template>
