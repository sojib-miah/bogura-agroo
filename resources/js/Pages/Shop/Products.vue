<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { SlidersHorizontal } from "@lucide/vue";
import { clean, count } from "../../lib/format";
import Field from "../../ui/Field.vue";
import Empty from "../../ui/Empty.vue";
import Pager from "../../ui/Pager.vue";
import ProductCard from "../../ui/ProductCard.vue";
import { t } from "../../lib/i18n";

const props = defineProps({ products: Object, filters: Object, category: Object, brands: Array, districts: Array, facets: [Object, Array] });
const blank = { q: "", category: "", brand: "", shop: "", district: "", min: "", max: "", rating: "", stock: false, free: false, deals: false, sort: "new" };
const read = () => ({ ...blank, ...props.filters, stock: !!Number(props.filters.stock), free: !!Number(props.filters.free), deals: !!Number(props.filters.deals), spec: { ...props.filters.spec } });
const f = ref(read());
watch(() => props.filters, () => (f.value = read()));

const go = () => {
    const query = clean(f.value);
    for (const k of ["stock", "free", "deals"]) if (query[k]) query[k] = 1;
    query.spec = clean(f.value.spec);
    if (query.sort === "new") delete query.sort;
    router.get("/products", query, { preserveState: true, preserveScroll: true });
};
const browse = () => { f.value.spec = {}; go(); }; // details belong to one category
const show = ref(false);
const title = computed(() => (props.filters.q ? t("Results for “:filters”", { filters: props.filters.q }) : props.category?.name ?? (f.value.deals ? t("Deals") : t("All products"))));
const top = computed(() => props.category?.parent?.slug ?? props.category?.slug);
const children = computed(() => usePage().props.categories.find((c) => c.slug === top.value)?.children ?? []);
const used = computed(() => Object.keys(clean({ ...props.filters, sort: "", q: "", spec: "" })).length + Object.keys(props.filters.spec ?? {}).length);
</script>

<template>
    <Head :title="title" />
    <div class="wrap pt-6">
        <nav v-if="category" class="mb-2 text-sm text-mute" :aria-label="t('Breadcrumb')">
            <Link href="/products" class="hover:text-leaf">{{ t("All products") }}</Link>
            <template v-if="category.parent"> / <Link :href="`/products?category=${category.parent.slug}`" class="hover:text-leaf">{{ category.parent.name }}</Link></template>
            / {{ category.name }}
        </nav>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-3xl">{{ title }}</h1>
                <p class="num text-mute">{{ count(products.total, ":n product", ":n products") }}</p>
            </div>
            <div class="flex gap-2">
                <button class="btn-line lg:hidden!" :aria-expanded="show" @click="show = !show"><SlidersHorizontal :size="18" />{{ t("Filter") }}<template v-if="used"> ({{ num(used) }})</template></button>
                <Field v-model="f.sort" type="select" :aria-label="t('Sort by')" :options="[['new', t('Newest first')], ['popular', t('Most bought')], ['rating', t('Best rated')], ['price', t('Price: low to high')], ['price-desc', t('Price: high to low')]]" @change="go" />
            </div>
        </div>
        <div v-if="children.length" class="no-bar -mx-1 mt-3 flex gap-1.5 overflow-x-auto p-1">
            <Link v-for="c in children" :key="c.id" :href="`/products?category=${c.slug}`" class="chip" :class="{ 'chip-on': c.slug === category?.slug }">{{ c.name }}</Link>
        </div>

        <div class="mt-5 grid items-start gap-6 lg:grid-cols-[236px_1fr]">
            <form class="card gap-4 p-4 lg:sticky lg:top-36 lg:grid" :class="show ? 'grid' : 'hidden'" :aria-label="t('Filters')" @submit.prevent="go">
                <Field v-model="f.category" :label="t('Category')" type="select" @change="browse">
                    <option value="">{{ t("Everything") }}</option>
                    <template v-for="c in $page.props.categories" :key="c.id">
                        <option :value="c.slug">{{ c.name }}</option>
                        <option v-for="k in c.children" :key="k.id" :value="k.slug">&nbsp;&nbsp;&nbsp;{{ k.name }}</option>
                    </template>
                </Field>
                <fieldset>
                    <legend class="mb-1.5 font-medium">{{ t("Price in taka") }}</legend>
                    <div class="flex items-center gap-2">
                        <input v-model="f.min" type="number" min="0" class="input px-2.5" :placeholder="t('From')" :aria-label="t('Lowest price')" @change="go" />
                        <input v-model="f.max" type="number" min="0" class="input px-2.5" :placeholder="t('To')" :aria-label="t('Highest price')" @change="go" />
                    </div>
                </fieldset>
                <Field v-if="brands.length" v-model="f.brand" :label="t('Brand')" type="select" :options="brands.map((b) => [b.slug, b.name])" @change="go"><option value="">{{ t("Any brand") }}</option></Field>
                <Field v-for="(values, name) in facets" :key="name" v-model="f.spec[name]" :label="name" type="select" :options="values" @change="go"><option :value="undefined">{{ t("Any") }}</option></Field>
                <Field v-model="f.district" :label="t('Ships from')" type="select" :options="districts.map((d) => [d, t(d)])" @change="go"><option value="">{{ t("Anywhere") }}</option></Field>
                <Field v-model="f.rating" :label="t('Rating')" type="select" :options="[['4', t(':n stars and up', { n: 4 })], ['3', t(':n stars and up', { n: 3 })]]" @change="go"><option value="">{{ t("Any rating") }}</option></Field>
                <div>
                    <Field v-model="f.stock" type="checkbox" :label="t('In stock')" @change="go" />
                    <Field v-model="f.free" type="checkbox" :label="t('Free delivery')" @change="go" />
                    <Field v-model="f.deals" type="checkbox" :label="t('On sale')" @change="go" />
                </div>
                <Link v-if="used" href="/products" class="link">{{ t("Clear filters") }}</Link>
            </form>

            <div>
                <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4">
                    <ProductCard v-for="(p, i) in products.data" :key="p.id" :p="p" :eager="i < 4" />
                </div>
                <Empty v-else :title="t('Nothing matches')"><p>{{ t("Try fewer filters or a shorter search.") }}</p><Link href="/products" class="btn mt-4">{{ t("Show all products") }}</Link></Empty>
                <Pager :data="products" />
            </div>
        </div>
    </div>
</template>
