<script setup>
import { Link } from "@inertiajs/vue3";
import { BadgeCheck, MapPin, Star } from "@lucide/vue";
import { count, img, shade } from "../lib/format";
defineProps({ s: Object });
</script>

<template>
    <article class="card group relative flex items-center gap-3 p-3.5 transition hover:border-leaf">
        <img v-if="s.logo" :src="img(s.logo)" alt="" loading="lazy" class="size-14 shrink-0 rounded-full object-cover" />
        <span v-else class="grid size-14 shrink-0 place-items-center rounded-full font-sign text-2xl font-bold text-white" :style="{ background: shade(s.id) }" aria-hidden="true">{{ s.shop_name[0] }}</span>
        <div class="min-w-0">
            <h3 class="flex items-center gap-1 text-[17px]">
                <Link :href="`/shop/${s.slug}`" class="truncate after:absolute after:inset-0 group-hover:text-leaf">{{ s.shop_name }}</Link>
                <BadgeCheck v-if="s.is_verified" :size="16" class="shrink-0 text-leaf" :aria-label="t('Verified shop')" />
            </h3>
            <p class="mt-0.5 flex flex-wrap items-center gap-x-2.5 text-sm text-mute">
                <span v-if="s.district" class="inline-flex items-center gap-1"><MapPin :size="13" />{{ t(s.district) }}</span>
                <span v-if="s.total_reviews" class="inline-flex items-center gap-1"><Star :size="13" class="text-sun" fill="currentColor" />{{ num(Number(s.rating)) }}</span>
                <span>{{ count(s.products_count, ":n item", ":n items") }}</span>
            </p>
        </div>
    </article>
</template>
