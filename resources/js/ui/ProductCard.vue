<script setup>
import { Link, router } from "@inertiajs/vue3";
import { Scale, ShoppingBag, Star } from "@lucide/vue";
import { money, shade } from "../lib/format";
import { picked, toggleCompare } from "../lib/compare";
import { complain } from "../lib/toast";
import Pic from "./Pic.vue";

const props = defineProps({ p: Object, eager: Boolean });
const add = () => router.post("/cart", { product_id: props.p.id, quantity: 1 }, { preserveScroll: true, preserveState: true, onError: complain });
</script>

<template>
    <article class="card group relative flex flex-col overflow-hidden transition hover:border-leaf">
        <div class="relative aspect-square overflow-hidden bg-soft">
            <Pic :src="p.thumbnail" :icon="p.icon" :tone="p.shop.id" :eager="eager" class="transition duration-300 group-hover:scale-105" />
            <span v-if="p.off" class="absolute top-2.5 left-2.5 rounded-md bg-[#c8174f] px-2 py-0.5 text-sm font-bold text-white">{{ t(":off% off", { off: p.off }) }}</span>
            <button type="button" class="absolute top-1.5 right-1.5 z-10 grid size-9 place-items-center rounded-full border transition" :class="picked.includes(p.id) ? 'border-leaf bg-leaf text-leaf-ink' : 'border-line bg-card text-mute hover:text-leaf'" :aria-label="t('Compare :name', { name: p.name })" :aria-pressed="picked.includes(p.id)" @click="toggleCompare(p.id)"><Scale :size="16" /></button>
            <span v-if="p.stock === 'out_of_stock'" class="absolute inset-x-0 bottom-0 bg-ink/85 py-1 text-center text-sm font-semibold text-bg">{{ t("Sold out") }}</span>
        </div>
        <div class="flex flex-1 flex-col gap-1.5 p-3">
            <span class="flex items-center gap-1.5 truncate text-[13px] text-mute">
                <i class="size-2 shrink-0 rounded-full" :style="{ background: shade(p.shop.id) }" />{{ p.shop.name }}
            </span>
            <h3 class="line-clamp-2 font-sans text-[15px] leading-snug font-medium">
                <Link :href="`/product/${p.slug}`" class="after:absolute after:inset-0">{{ p.name }}</Link>
            </h3>
            <span v-if="p.reviews" class="flex items-center gap-1 text-[13px] text-mute">
                <Star :size="14" class="text-sun" fill="currentColor" />{{ num(p.rating) }} ({{ num(p.reviews) }})
            </span>
            <div class="mt-auto flex items-end justify-between gap-1 pt-1">
                <div class="min-w-0">
                    <s v-if="p.was" class="num block pl-1 text-[13px] text-mute">{{ money(p.was) }}</s>
                    <span class="tag num -ml-1">{{ money(p.price) }}</span>
                </div>
                <button v-if="p.stock !== 'out_of_stock' && !p.has_variants" type="button" class="relative z-10 grid size-10 shrink-0 place-items-center rounded-xl bg-leaf-soft text-leaf transition hover:bg-leaf hover:text-leaf-ink" :aria-label="t('Add :name to cart', { name: p.name })" @click="add">
                    <ShoppingBag :size="19" />
                </button>
            </div>
        </div>
    </article>
</template>
