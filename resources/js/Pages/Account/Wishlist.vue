<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AccountNav from "../../ui/AccountNav.vue";
import Empty from "../../ui/Empty.vue";
import ProductCard from "../../ui/ProductCard.vue";
defineProps({ products: Array });
</script>

<template>
    <Head title="Wishlist" />
    <AccountNav>
        <h1 class="mb-4 text-3xl">Wishlist</h1>
        <div v-if="products.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-5"><ProductCard v-for="p in products" :key="p.id" :p="p" /></div>
        <Empty v-else title="Nothing saved yet"><p>Press “Save for later” on a product and it waits for you here.</p><Link href="/products" class="btn mt-4">Browse products</Link></Empty>
    </AccountNav>
</template>
