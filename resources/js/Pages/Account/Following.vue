<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AccountNav from "../../ui/AccountNav.vue";
import Empty from "../../ui/Empty.vue";
import ShopCard from "../../ui/ShopCard.vue";
defineProps({ shops: Array });
</script>

<template>
    <Head :title="t('Shops you follow')" />
    <AccountNav>
        <h1 class="mb-4 text-3xl">{{ t("Shops you follow") }}</h1>
        <div v-if="shops.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><ShopCard v-for="s in shops" :key="s.id" :s="s" /></div>
        <Empty v-else :title="t('You follow no shops yet')"><p>{{ t("Follow a shop and we tell you when it adds a product.") }}</p><Link href="/shops" class="btn mt-4">{{ t("Browse shops") }}</Link></Empty>
    </AccountNav>
</template>
