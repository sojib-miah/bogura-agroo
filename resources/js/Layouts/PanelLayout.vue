<script setup>
import { computed, ref } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { BadgePercent, Bell, ChartColumn, CircleHelp, CreditCard, ExternalLink, Image, Inbox, LayoutDashboard, LogOut, Menu, MessageSquare, MessagesSquare, Moon, Package, Settings, Shapes, ShieldCheck, ShoppingCart, Star, Store, Sun, Tags, Users, Wallet, X } from "@lucide/vue";
import { img } from "../lib/format";
import { dark, toggleTheme } from "../lib/theme";
import Flash from "../ui/Flash.vue";
import Status from "../ui/Status.vue";

const page = usePage();
const me = computed(() => page.props.auth.user);
const admin = computed(() => page.url.startsWith("/admin"));
const path = computed(() => page.url.split("?")[0]);
const open = ref(false);
const find = ref("");
router.on("navigate", () => (open.value = false));

// [address, label, icon, permission]
const sellerMenu = [
    ["/seller", "Dashboard", LayoutDashboard], ["/seller/orders", "Orders", ShoppingCart], ["/seller/products", "Products", Package], ["/seller/wallet", "Wallet", Wallet],
    ["/seller/coupons", "Coupons", BadgePercent], ["/seller/messages", "Messages", MessagesSquare], ["/seller/feedback", "Questions and reviews", MessageSquare], ["/seller/settings", "Shop settings", Settings], ["/help/seller", "How to use", CircleHelp],
];
const adminMenu = [
    ["/admin", "Dashboard", LayoutDashboard], ["/admin/orders", "Orders", ShoppingCart, "view orders"], ["/admin/payments", "Payments", CreditCard, "manage payments"],
    ["/admin/vendors", "Shops and commission", Store, "view vendors"], ["/admin/withdrawals", "Withdrawals", Wallet, "manage withdrawals"], ["/admin/report", "Commission report", ChartColumn, "view reports"],
    ["/admin/products", "Products", Package, "view products"], ["/admin/categories", "Categories", Shapes, "view categories"], ["/admin/brands", "Brands", Tags, "view brands"],
    ["/admin/coupons", "Coupons", BadgePercent, "manage coupons"], ["/admin/banners", "Banners", Image, "manage content"], ["/admin/reviews", "Reviews", Star, "manage content"], ["/admin/messages", "Messages", Inbox, "manage content"],
    ["/admin/users", "Users", Users, "view users"], ["/admin/roles", "Roles and permissions", ShieldCheck, "view roles"], ["/admin/settings", "Settings", Settings, "manage settings"], ["/admin/help", "How to use", CircleHelp],
];
const items = computed(() => (admin.value ? adminMenu : sellerMenu)
    .filter(([, label, , can]) => (!can || me.value.super || me.value.can.includes(can)) && label.toLowerCase().includes(find.value.trim().toLowerCase())));
const on = (url) => (/^\/(admin|seller)$/.test(url) ? path.value === url : path.value.startsWith(url));
</script>

<template>
    <div class="lg:grid lg:grid-cols-[256px_1fr]">
        <div v-if="open" class="fixed inset-0 z-40 bg-black/50 lg:hidden" @click="open = false" />
        <aside class="no-print fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-[#0a3d2f] text-[#d5e8e0] transition-transform lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0" :class="open ? '' : 'invisible -translate-x-full lg:visible'">
            <div class="flex items-center gap-3 px-4 pt-4 pb-2">
                <Link href="/" class="min-w-0 flex-1">
                    <b class="block truncate font-sign text-xl leading-tight text-white">{{ admin ? page.props.site.name : me.shop?.shop_name }}</b>
                    <span class="text-sm">{{ admin ? "Admin panel" : "Seller panel" }}</span>
                </Link>
                <button class="grid size-10 place-items-center lg:hidden" aria-label="Close menu" @click="open = false"><X :size="20" /></button>
            </div>
            <input v-if="admin" v-model="find" type="search" placeholder="Find in menu" aria-label="Find in menu" class="mx-4 mb-1 rounded-lg bg-white/10 px-3 py-2 text-white outline-none placeholder:text-[#a9c8bc] focus:bg-white/15" />
            <nav class="flex-1 overflow-y-auto px-2.5 py-1.5" aria-label="Panel">
                <Link v-for="[url, label, glyph] in items" :key="url" :href="url" class="flex min-h-10.5 items-center gap-3 rounded-lg px-3 font-medium hover:bg-white/10" :class="{ 'bg-sun! text-[#2b1c00]': on(url) }" :aria-current="on(url) ? 'page' : undefined">
                    <component :is="glyph" :size="19" class="shrink-0" />{{ label }}
                </Link>
            </nav>
            <Link href="/logout" method="post" as="button" class="flex items-center gap-3 border-t border-white/15 px-5.5 py-3.5 text-left hover:bg-white/10"><LogOut :size="19" />Log out</Link>
        </aside>

        <div class="min-w-0">
            <header class="no-print sticky top-0 z-30 flex items-center gap-1 border-b border-line bg-card px-3 py-1.5 sm:px-6">
                <button class="icon-btn lg:hidden" aria-label="Open menu" @click="open = true"><Menu :size="22" /></button>
                <Link v-if="admin && me.shop" href="/seller" class="link ml-2">My shop</Link>
                <Link v-else-if="!admin && (me.super || me.can.length)" href="/admin" class="link ml-2">Admin panel</Link>
                <span class="flex-1" />
                <a :href="!admin && me.shop?.status === 'approved' ? `/shop/${me.shop.slug}` : '/'" target="_blank" class="icon-btn" aria-label="View the store in a new tab"><ExternalLink :size="20" /></a>
                <button class="icon-btn" :aria-label="dark ? 'Use light colours' : 'Use dark colours'" @click="toggleTheme"><component :is="dark ? Sun : Moon" :size="20" /></button>
                <Link href="/account/notifications" class="icon-btn" :aria-label="`Notifications, ${me.unread} unread`"><Bell :size="20" /><i v-if="me.unread" class="absolute top-2 right-2 size-2.5 rounded-full border-2 border-card bg-rani" /></Link>
                <Link href="/account/profile" class="ml-1 grid size-10 place-items-center overflow-hidden rounded-full bg-leaf font-sign text-lg font-bold text-leaf-ink" aria-label="Your profile">
                    <img v-if="me.image" :src="img(me.image)" alt="" class="size-full object-cover" /><template v-else>{{ me.name[0].toUpperCase() }}</template>
                </Link>
            </header>
            <main class="mx-auto max-w-[1200px] p-4 sm:p-6">
                <div v-if="!admin && me.shop && me.shop.status !== 'approved'" class="card mb-5 flex flex-wrap items-center gap-3 border-sun p-4">
                    <Status :value="me.shop.status">{{ { pending: "Waiting for approval", rejected: "Not approved", suspended: "Suspended" }[me.shop.status] }}</Status>
                    <p class="flex-1">{{ me.shop.status_note || (me.shop.status === "pending" ? "You can add products now. Customers will see them once an admin approves your shop." : "Your products are hidden from customers. Contact support to sort it out.") }}</p>
                </div>
                <slot />
            </main>
        </div>
    </div>
    <Flash />
</template>
