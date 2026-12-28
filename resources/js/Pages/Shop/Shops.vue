<script setup>
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { clean } from "../../lib/format";
import Field from "../../ui/Field.vue";
import Empty from "../../ui/Empty.vue";
import Pager from "../../ui/Pager.vue";
import ShopCard from "../../ui/ShopCard.vue";

const props = defineProps({ shops: Object, districts: Array, filters: Object });
const f = ref({ q: "", district: "", ...props.filters });
const go = () => router.get("/shops", clean(f.value), { preserveState: true });
</script>

<template>
    <Head :title="t('Shops')" />
    <div class="wrap pt-6">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <h1 class="text-3xl">{{ t("Every shop on the street") }}</h1>
            <form class="flex w-full gap-2 sm:w-auto" role="search" @submit.prevent="go">
                <Field v-model="f.q" type="search" :placeholder="t('Shop name')" :aria-label="t('Shop name')" class="flex-1" @search="go" />
                <Field v-model="f.district" type="select" :aria-label="t('District')" :options="districts.map((d) => [d, t(d)])" @change="go"><option value="">{{ t("All districts") }}</option></Field>
            </form>
        </div>
        <div v-if="shops.data.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><ShopCard v-for="s in shops.data" :key="s.id" :s="s" /></div>
        <Empty v-else :title="t('No shop found')"><Link href="/shops" class="btn mt-2">{{ t("Show all shops") }}</Link></Empty>
        <Pager :data="shops" class="mt-10" />
    </div>
</template>
