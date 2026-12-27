<script setup>
import { computed, ref, watch } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { SlidersHorizontal } from "@lucide/vue";
import { clean } from "../../lib/format";
import Field from "../../ui/Field.vue";
import Empty from "../../ui/Empty.vue";
import Pager from "../../ui/Pager.vue";
import ProductCard from "../../ui/ProductCard.vue";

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
const title = computed(() => (props.filters.q ? `Results for “${props.filters.q}”` : props.category?.name ?? (f.value.deals ? "Deals" : "All products")));
const top = computed(() => props.category?.parent?.slug ?? props.category?.slug);
const children = computed(() => usePage().props.categories.find((c) => c.slug === top.value)?.children ?? []);
const used = computed(() => Object.keys(clean({ ...props.filters, sort: "", q: "", spec: "" })).length + Object.keys(props.filters.spec ?? {}).length);
</script>

<template>
    <Head :title="title" />
    <div class="wrap pt-6">
        <nav v-if="category" class="mb-2 text-sm text-mute" aria-label="Breadcrumb">
            <Link href="/products" class="hover:text-leaf">All products</Link>
            <template v-if="category.parent"> / <Link :href="`/products?category=${category.parent.slug}`" class="hover:text-leaf">{{ category.parent.name }}</Link></template>
            / {{ category.name }}
        </nav>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-3xl">{{ title }}</h1>
                <p class="num text-mute">{{ products.total }} {{ products.total === 1 ? "product" : "products" }}</p>
            </div>
            <div class="flex gap-2">
                <button class="btn-line lg:hidden!" :aria-expanded="show" @click="show = !show"><SlidersHorizontal :size="18" />Filter<template v-if="used"> ({{ used }})</template></button>
                <Field v-model="f.sort" type="select" aria-label="Sort by" :options="[['new', 'Newest first'], ['popular', 'Most bought'], ['rating', 'Best rated'], ['price', 'Price: low to high'], ['price-desc', 'Price: high to low']]" @change="go" />
            </div>
        </div>
        <div v-if="children.length" class="no-bar -mx-1 mt-3 flex gap-1.5 overflow-x-auto p-1">
            <Link v-for="c in children" :key="c.id" :href="`/products?category=${c.slug}`" class="chip" :class="{ 'chip-on': c.slug === category?.slug }">{{ c.name }}</Link>
        </div>

        <div class="mt-5 grid items-start gap-6 lg:grid-cols-[236px_1fr]">
            <form class="card gap-4 p-4 lg:sticky lg:top-36 lg:grid" :class="show ? 'grid' : 'hidden'" aria-label="Filters" @submit.prevent="go">
                <Field v-model="f.category" label="Category" type="select" @change="browse">
                    <option value="">Everything</option>
                    <template v-for="c in $page.props.categories" :key="c.id">
                        <option :value="c.slug">{{ c.name }}</option>
                        <option v-for="k in c.children" :key="k.id" :value="k.slug">&nbsp;&nbsp;&nbsp;{{ k.name }}</option>
                    </template>
                </Field>
                <fieldset>
                    <legend class="mb-1.5 font-medium">Price in taka</legend>
                    <div class="flex items-center gap-2">
                        <input v-model="f.min" type="number" min="0" class="input px-2.5" placeholder="From" aria-label="Lowest price" @change="go" />
                        <input v-model="f.max" type="number" min="0" class="input px-2.5" placeholder="To" aria-label="Highest price" @change="go" />
                    </div>
                </fieldset>
                <Field v-if="brands.length" v-model="f.brand" label="Brand" type="select" :options="brands.map((b) => [b.slug, b.name])" @change="go"><option value="">Any brand</option></Field>
                <Field v-for="(values, name) in facets" :key="name" v-model="f.spec[name]" :label="name" type="select" :options="values" @change="go"><option :value="undefined">Any</option></Field>
                <Field v-model="f.district" label="Ships from" type="select" :options="districts" @change="go"><option value="">Anywhere</option></Field>
                <Field v-model="f.rating" label="Rating" type="select" :options="[['4', '4 stars and up'], ['3', '3 stars and up']]" @change="go"><option value="">Any rating</option></Field>
                <div>
                    <Field v-model="f.stock" type="checkbox" label="In stock" @change="go" />
                    <Field v-model="f.free" type="checkbox" label="Free delivery" @change="go" />
                    <Field v-model="f.deals" type="checkbox" label="On sale" @change="go" />
                </div>
                <Link v-if="used" href="/products" class="link">Clear filters</Link>
            </form>

            <div>
                <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4">
                    <ProductCard v-for="(p, i) in products.data" :key="p.id" :p="p" :eager="i < 4" />
                </div>
                <Empty v-else title="Nothing matches"><p>Try fewer filters or a shorter search.</p><Link href="/products" class="btn mt-4">Show all products</Link></Empty>
                <Pager :data="products" />
            </div>
        </div>
    </div>
</template>
