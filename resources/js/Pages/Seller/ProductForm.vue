<script setup>
import { computed, onUnmounted, ref } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { ImagePlus, Plus, Trash2, X } from "@lucide/vue";
import { img, money, pct } from "../../lib/format";
import Field from "../../ui/Field.vue";
import PageHead from "../../ui/PageHead.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ product: Object, categories: Array, brands: Array, units: Array, base: String, rate: [Number, String], shops: Array });
const p = props.product ?? {};
const v = (key, fallback = "") => p[key] ?? fallback;
const local = (d) => (d ? new Date(new Date(d) - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16) : "");
const n = (key) => (p[key] === null || p[key] === undefined ? "" : Number(p[key]));

const form = useForm({
    ...(props.shops && { vendor_id: "" }),
    name: v("name"), category_id: v("category_id"), brand_id: v("brand_id"), unit: v("unit", "pcs"), short_description: v("short_description"), description: v("description"),
    price: n("price"), compare_price: n("compare_price"), cost_price: n("cost_price"), special_price: n("special_price"), special_price_start: local(p.special_price_start), special_price_end: local(p.special_price_end), tax_rate: n("tax_rate"), tax_included: v("tax_included", false),
    stock_quantity: v("stock_quantity", 1), low_stock_threshold: v("low_stock_threshold", 5), manage_stock: v("manage_stock", true), in_stock: v("in_stock", true), backorders: v("backorders", false),
    sku: v("sku"), part_no: v("part_no"), product_code: v("product_code"), barcode: v("barcode"), model_number: v("model_number"), hsn_code: v("hsn_code"),
    weight: n("weight"), length: n("length"), width: n("width"), height: n("height"), free_shipping: v("free_shipping", false), shipping_cost: n("shipping_cost"),
    warranty_type: v("warranty_type"), warranty_duration: v("warranty_duration"), warranty_details: v("warranty_details"), is_returnable: v("is_returnable", false), return_days: v("return_days"),
    video_url: v("video_url"), status: v("status", "active"), is_new: v("is_new", true), meta_title: v("meta_title"), meta_description: v("meta_description"), meta_keywords: v("meta_keywords"),
    specs: v("specs", []) ?? [], variants: (p.variants ?? []).map((x) => ({ id: x.id, name: x.name, price: x.price ?? "", stock_quantity: x.stock_quantity })),
    keep: (p.images ?? []).map((i) => i.id), images: [],
});

const kept = computed(() => (p.images ?? []).filter((i) => form.keep.includes(i.id)));
const previews = ref([]);
const pick = (e) => {
    for (const file of [...e.target.files].slice(0, 8 - kept.value.length - form.images.length)) {
        form.images.push(file);
        previews.value.push(URL.createObjectURL(file));
    }
    e.target.value = "";
};
const drop = (i) => { URL.revokeObjectURL(previews.value[i]); previews.value.splice(i, 1); form.images.splice(i, 1); };
onUnmounted(() => previews.value.forEach((u) => URL.revokeObjectURL(u)));

const price = computed(() => Number(form.special_price) || Number(form.price) || 0);
const cut = computed(() => (price.value * Number(props.rate)) / 100);
const photoError = computed(() => form.errors.images ?? Object.entries(form.errors).find(([k]) => k.startsWith("images."))?.[1]);
const more = [
    [t("Codes"), ["sku", "product_code", "barcode", "model_number", "part_no", "hsn_code"]], [t("Search engines"), ["meta_title", "meta_description", "meta_keywords"]],
];
const opened = (keys) => keys.some((k) => form[k] || form.errors[k]);
const save = () => form.transform((d) => ({ ...d, special_price_start: d.special_price_start ? new Date(d.special_price_start).toISOString() : "", special_price_end: d.special_price_end ? new Date(d.special_price_end).toISOString() : "" }))
    .post(props.product ? `${props.base}/${p.id}` : props.base, { forceFormData: true, onError: () => setTimeout(() => document.querySelector("[role=alert]")?.scrollIntoView({ block: "center", behavior: "smooth" })) });
</script>

<template>
    <PageHead :title="product ? t('Edit product') : t('Add a product')"><Link :href="base" class="btn-line">{{ t("Cancel") }}</Link></PageHead>
    <form class="grid items-start gap-5 lg:grid-cols-[1fr_330px]" novalidate @submit.prevent="save">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-5">
            <section class="card grid gap-4 p-5">
                <Field v-if="shops" v-model="form.vendor_id" :label="t('Shop')" type="select" required :options="shops.map((s) => [s.id, s.shop_name])" :error="form.errors.vendor_id"><option value="" disabled>{{ t("Choose") }}</option></Field>
                <Field v-model="form.name" :label="t('Name')" required :error="form.errors.name" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <Field v-model="form.category_id" :label="t('Category')" type="select" required :error="form.errors.category_id">
                        <option value="" disabled>{{ t("Choose") }}</option>
                        <template v-for="c in categories" :key="c.id"><option :value="c.id">{{ c.name }}</option><option v-for="k in c.children" :key="k.id" :value="k.id">&nbsp;&nbsp;&nbsp;{{ k.name }}</option></template>
                    </Field>
                    <Field v-model="form.brand_id" :label="t('Brand')" type="select" :options="brands.map((b) => [b.id, b.name])" :error="form.errors.brand_id"><option value="">{{ t("No brand") }}</option></Field>
                    <Field v-model="form.unit" :label="t('Sold by the')" type="select" :options="units.map((u) => [u, t(u)])" :error="form.errors.unit" />
                </div>
                <Field v-model="form.short_description" :label="t('One-line summary')" type="textarea" :rows="2" maxlength="500" :error="form.errors.short_description" />
                <Field v-model="form.description" :label="t('Full description')" type="textarea" :rows="8" :hint="t('Start a line with “- ” for a list or “## ” for a heading. Wrap words in ** to make them bold.')" :error="form.errors.description" />
            </section>

            <section class="card p-5">
                <h2 class="mb-3 text-xl">{{ t("Photos") }}</h2>
                <div class="flex flex-wrap gap-3">
                    <div v-for="(i, x) in kept" :key="i.id" class="relative size-26 overflow-hidden rounded-xl border border-line"><img :src="img(i.path)" alt="" class="size-full object-cover" /><span v-if="!x" class="absolute inset-x-0 bottom-0 bg-ink/80 text-center text-xs text-bg">{{ t("Main photo") }}</span><button type="button" class="absolute top-1 right-1 grid size-8 place-items-center rounded-full bg-card" :aria-label="t('Remove photo')" @click="form.keep = form.keep.filter((id) => id !== i.id)"><X :size="16" /></button></div>
                    <div v-for="(u, i) in previews" :key="u" class="relative size-26 overflow-hidden rounded-xl border-2 border-leaf"><img :src="u" alt="" class="size-full object-cover" /><button type="button" class="absolute top-1 right-1 grid size-8 place-items-center rounded-full bg-card" :aria-label="t('Remove photo')" @click="drop(i)"><X :size="16" /></button></div>
                    <label v-if="kept.length + form.images.length < 8" class="grid size-26 cursor-pointer place-items-center content-center gap-1 rounded-xl border-2 border-dashed border-line bg-soft text-sm text-mute focus-within:border-leaf hover:border-leaf"><ImagePlus :size="24" />{{ t("Add photos") }}<input type="file" multiple accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pick" /></label>
                </div>
                <p v-if="photoError" class="mt-2 text-sm font-medium text-rani" role="alert">{{ photoError }}</p>
                <p v-else class="mt-2 text-sm text-mute">{{ t("Up to 8. Large photos are shrunk for you.") }}</p>
                <Field v-model="form.video_url" class="mt-4" :label="t('Video link')" type="url" placeholder="https://youtube.com/…" :error="form.errors.video_url" />
            </section>

            <section class="card p-5">
                <h2 class="text-xl">{{ t("Sizes, colours and other options") }}</h2>
                <p class="mb-3 text-mute">{{ t("Skip this if there is only one version. An empty price uses the main price.") }}</p>
                <div v-for="(o, i) in form.variants" :key="i" class="mb-2.5 grid grid-cols-[1fr_1fr_auto] items-start sm:grid-cols-[1fr_6.5rem_5.5rem_auto] gap-2">
                    <Field v-model="o.name" class="max-sm:col-span-full" :placeholder="t('Red, XL')" :aria-label="t('Option name')" :error="form.errors[`variants.${i}.name`]" /><Field v-model="o.price" type="number" :placeholder="t('Price')" :aria-label="t('Option price')" :error="form.errors[`variants.${i}.price`]" /><Field v-model="o.stock_quantity" type="number" :placeholder="t('Stock')" :aria-label="t('Option stock')" :error="form.errors[`variants.${i}.stock_quantity`]" />
                    <button type="button" class="icon-btn text-rani" :aria-label="t('Remove option')" @click="form.variants.splice(i, 1)"><Trash2 :size="17" /></button>
                </div>
                <button type="button" class="btn-line btn-sm" @click="form.variants.push({ id: null, name: '', price: '', stock_quantity: 1 })"><Plus :size="16" />{{ t("Add an option") }}</button>
            </section>

            <section class="card p-5">
                <h2 class="text-xl">{{ t("Details") }}</h2>
                <p class="mb-3 text-mute">{{ t("Anything a buyer would ask: fabric, screen size, ingredients, year of make.") }}</p>
                <div v-for="(s, i) in form.specs" :key="i" class="mb-2.5 grid grid-cols-[1fr_1.5fr_auto] items-start gap-2"><Field v-model="s.name" :placeholder="t('Fabric')" :aria-label="t('Detail name')" :error="form.errors[`specs.${i}.name`]" /><Field v-model="s.value" :placeholder="t('100% cotton')" :aria-label="t('Detail value')" :error="form.errors[`specs.${i}.value`]" /><button type="button" class="icon-btn text-rani" :aria-label="t('Remove detail')" @click="form.specs.splice(i, 1)"><Trash2 :size="17" /></button></div>
                <button type="button" class="btn-line btn-sm" @click="form.specs.push({ name: '', value: '' })"><Plus :size="16" />{{ t("Add a detail") }}</button>
            </section>

            <section class="card grid gap-4 p-5 sm:grid-cols-2">
                <h2 class="text-xl sm:col-span-2">{{ t("Delivery, returns and warranty") }}</h2>
                <Field v-model="form.free_shipping" type="checkbox" :label="t('Free delivery')" :hint="t('You cover the courier.')" />
                <Field v-if="!form.free_shipping" v-model="form.shipping_cost" :label="t('Own delivery fee')" type="number" suffix="৳" :hint="t('Empty uses the site’s usual fee.')" :error="form.errors.shipping_cost" />
                <Field v-model="form.is_returnable" type="checkbox" class="sm:col-start-1" :label="t('Buyers can return it')" />
                <Field v-if="form.is_returnable" v-model="form.return_days" :label="t('Days to return')" type="number" placeholder="7" :error="form.errors.return_days" />
                <Field v-model="form.warranty_duration" class="sm:col-start-1" :label="t('Warranty length')" :placeholder="t('1 year')" :error="form.errors.warranty_duration" />
                <Field v-model="form.warranty_type" :label="t('Warranty from')" type="select" :options="[['Manufacturer', t('Manufacturer')], ['Seller', t('Seller')], ...(form.warranty_type && !['Manufacturer', 'Seller'].includes(form.warranty_type) ? [form.warranty_type] : [])]"><option value="">{{ t("No warranty") }}</option></Field>
                <Field v-model="form.warranty_details" class="sm:col-span-2" :label="t('Warranty terms')" type="textarea" :rows="2" :error="form.errors.warranty_details" />
                <div class="grid grid-cols-2 gap-3 sm:col-span-2 sm:grid-cols-4"><Field v-for="[k, l, s] in [['weight', t('Weight'), 'kg'], ['length', t('Length'), 'cm'], ['width', t('Width'), 'cm'], ['height', t('Height'), 'cm']]" :key="k" v-model="form[k]" :label="l" type="number" :suffix="s" :error="form.errors[k]" /></div>
            </section>

            <details v-for="[title, keys] in more" :key="title" class="card p-5" :open="opened(keys)">
                <summary class="font-sign text-xl font-bold">{{ title }}</summary>
                <div class="mt-4 grid gap-4 sm:grid-cols-2"><Field v-for="k in keys" :key="k" v-model="form[k]" :type="k === 'meta_description' ? 'textarea' : 'text'" :label="{ sku: t('SKU'), product_code: t('Product code'), barcode: t('Barcode'), model_number: t('Model number'), part_no: t('Part number'), hsn_code: t('HSN code'), meta_title: t('Page title'), meta_description: t('Page description'), meta_keywords: t('Search words') }[k]" :error="form.errors[k]" /></div>
            </details>
        </div>

        <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:sticky lg:top-20">
            <section class="card grid gap-4 p-5">
                <h2 class="text-xl">{{ t("Price") }}</h2>
                <Field v-model="form.price" :label="t('Price')" type="number" required suffix="৳" :error="form.errors.price" />
                <p v-if="price && rate !== null" class="num rounded-xl bg-leaf-soft p-3">{{ t("You keep") }} <b>{{ money(price - cut) }}</b> {{ t("after :rate commission.", { rate: pct(rate) }) }}</p>
                <Field v-model="form.compare_price" :label="t('Old price, crossed out')" type="number" suffix="৳" :error="form.errors.compare_price" />
                <Field v-model="form.special_price" :label="t('Sale price')" type="number" suffix="৳" :error="form.errors.special_price" />
                <template v-if="form.special_price"><Field v-model="form.special_price_start" :label="t('Sale starts')" type="datetime-local" :hint="t('Empty starts right away.')" :error="form.errors.special_price_start" /><Field v-model="form.special_price_end" :label="t('Sale ends')" type="datetime-local" :error="form.errors.special_price_end" /></template>
                <Field v-model="form.cost_price" :label="t('Your cost')" type="number" suffix="৳" :hint="t('Only you and the admins see this.')" :error="form.errors.cost_price" />
                <Field v-model="form.tax_rate" :label="t('VAT')" type="number" suffix="%" :error="form.errors.tax_rate" />
                <Field v-if="Number(form.tax_rate)" v-model="form.tax_included" type="checkbox" :label="t('The price already includes VAT')" />
            </section>
            <section class="card grid gap-3 p-5">
                <h2 class="text-xl">{{ t("Stock") }}</h2>
                <Field v-model="form.manage_stock" type="checkbox" :label="t('Count the stock')" :hint="t('Turn off for services and made-to-order work.')" />
                <template v-if="form.manage_stock">
                    <Field v-if="!form.variants.length" v-model="form.stock_quantity" :label="t('How many do you have?')" type="number" :error="form.errors.stock_quantity" />
                    <Field v-model="form.low_stock_threshold" :label="t('Warn me when it drops to')" type="number" :error="form.errors.low_stock_threshold" />
                    <Field v-model="form.backorders" type="checkbox" :label="t('Keep selling at zero')" />
                </template>
                <Field v-model="form.in_stock" type="checkbox" :label="t('Available now')" :hint="t('Untick to show it as sold out.')" />
            </section>
            <section class="card grid gap-3 p-5">
                <Field v-model="form.status" :label="t('Visibility')" type="select" :options="[['active', t('On sale')], ['inactive', t('Hidden')], ['draft', t('Draft')]]" />
                <Field v-model="form.is_new" type="checkbox" :label="t('Mark as new')" />
                <p v-if="Object.keys(form.errors).length" class="font-medium text-rani">{{ t("Some fields need fixing before this can be saved.") }}</p>
                <button class="btn" :disabled="form.processing">{{ form.processing ? t('Saving…') : t('Save product') }}</button>
            </section>
        </div>
    </form>
</template>
