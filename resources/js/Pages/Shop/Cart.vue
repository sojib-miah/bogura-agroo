<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { Minus, Plus, Trash2 } from "@lucide/vue";
import { money, shade } from "../../lib/format";
import Empty from "../../ui/Empty.vue";
import Pic from "../../ui/Pic.vue";
import Totals from "../../ui/Totals.vue";
import CouponBox from "../../ui/CouponBox.vue";

defineProps({ cart: Object });
const set = (line, quantity) => router.patch(`/cart/${line.key}`, { quantity: Math.max(0, Number(quantity) || 0) }, { preserveScroll: true });
</script>

<template>
    <Head :title="t('Cart')" />
    <div class="wrap pt-6">
        <h1 class="mb-5 text-3xl">{{ t("Your cart") }}</h1>
        <Empty v-if="!cart.groups.length" :title="t('Your bag is empty')"><p>{{ t("Walk down the street and pick something.") }}</p><Link href="/products" class="btn mt-4">{{ t("Browse products") }}</Link></Empty>
        <div v-else class="grid items-start gap-6 lg:grid-cols-[1fr_340px]">
            <div class="grid gap-5">
                <section v-for="g in cart.groups" :key="g.shop.id" class="card overflow-hidden">
                    <div class="h-1.5" :style="{ background: shade(g.shop.id) }" />
                    <h2 class="px-4 pt-3 text-lg"><Link :href="`/shop/${g.shop.slug}`" class="hover:text-leaf">{{ g.shop.shop_name }}</Link></h2>
                    <article v-for="l in g.lines" :key="l.key" class="grid grid-cols-[72px_1fr] gap-x-4 gap-y-2 border-b border-line p-4 last:border-0 sm:grid-cols-[72px_1fr_auto_6.5rem] sm:items-center">
                        <Link :href="`/product/${l.slug}`" class="size-18 overflow-hidden rounded-xl" tabindex="-1" aria-hidden="true"><Pic :src="l.thumbnail" :icon="l.icon" :tone="g.shop.id" /></Link>
                        <div class="min-w-0">
                            <Link :href="`/product/${l.slug}`" class="font-medium hover:text-leaf">{{ l.name }}</Link>
                            <p class="text-sm text-mute"><template v-if="l.variant">{{ l.variant }} · </template>{{ t(":price per :unit", { price: money(l.price), unit: t(l.unit) }) }}</p>
                            <p v-if="l.available !== null && l.quantity > l.available" class="text-sm font-semibold text-rani">{{ l.available ? t('Only :available left', { available: l.available }) : t('Sold out') }}</p>
                        </div>
                        <div class="flex items-center max-sm:col-start-2">
                            <button class="icon-btn border border-line" :aria-label="l.quantity === 1 ? t('Remove :name', { name: l.name }) : t('One less')" @click="set(l, l.quantity - 1)"><component :is="l.quantity === 1 ? Trash2 : Minus" :size="16" /></button>
                            <input :value="l.quantity" type="number" min="0" class="num w-12 bg-transparent text-center font-semibold outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none" :aria-label="t('Quantity of :name', { name: l.name })" @change="set(l, $event.target.value)" />
                            <button class="icon-btn border border-line" :aria-label="t('One more')" :disabled="l.available !== null && l.quantity >= l.available" @click="set(l, l.quantity + 1)"><Plus :size="16" /></button>
                        </div>
                        <b class="num text-right font-sign text-lg max-sm:col-start-2 max-sm:text-left">{{ money(l.total) }}</b>
                    </article>
                </section>
            </div>
            <aside class="card grid gap-4 p-5 lg:sticky lg:top-36">
                <CouponBox :cart="cart" />
                <Totals :rows="[[t('Items'), cart.subtotal], [t('Discount'), -cart.discount], [t('Delivery, up to'), cart.shipping, true], [t('VAT'), cart.tax]]" :total="cart.total" />
                <p class="text-sm text-mute">{{ t("Each shop sends its own parcel. Delivery drops when the shop is in your district.") }}</p>
                <Link href="/checkout" class="btn">{{ t("Go to checkout") }}</Link>
            </aside>
        </div>
    </div>
</template>
