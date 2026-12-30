<script setup>
import { computed, ref } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { BadgePercent, Banknote, Bell, ChartColumn, CircleHelp, CreditCard, ExternalLink, Image, Inbox, LayoutDashboard, LogOut, MapPin, Menu, MessageSquare, MessagesSquare, Moon, Package, PackagePlus, ReceiptText, Settings, Shapes, ShieldCheck, ShoppingCart, Star, Store, Sun, Tags, Truck, Users, Wallet, X } from "@lucide/vue";
import { img } from "../lib/format";
import { dark, toggleTheme } from "../lib/theme";
import Flash from "../ui/Flash.vue";
import LangSwitch from "../ui/LangSwitch.vue";
import Status from "../ui/Status.vue";
import { t } from "../lib/i18n";

const page = usePage();
const me = computed(() => page.props.auth.user);
const admin = computed(() => page.url.startsWith("/admin"));
const path = computed(() => page.url.split("?")[0]);
const open = ref(false);
const find = ref("");
router.on("navigate", () => (open.value = false));

// [address, label, icon, permission]
const sellerMenu = [
    ["/seller", t("Dashboard"), LayoutDashboard], ["/seller/orders", t("Orders"), ShoppingCart], ["/seller/products", t("Products"), Package],
    ["/seller/sales", t("Counter sales"), ReceiptText], ["/seller/customers", t("Customers"), Users], ["/seller/purchases", t("Purchases"), PackagePlus], ["/seller/suppliers", t("Suppliers"), Truck],
    ["/seller/cash", t("Cash and expenses"), Banknote], ["/seller/accounts", t("Profit and accounts"), ChartColumn], ["/seller/wallet", t("Wallet"), Wallet],
    ["/seller/coupons", t("Coupons"), BadgePercent], ["/seller/messages", t("Messages"), MessagesSquare], ["/seller/feedback", t("Questions and reviews"), MessageSquare], ["/seller/settings", t("Shop settings"), Settings], ["/help/seller", t("How to use"), CircleHelp],
];
const adminMenu = [
    ["/admin", t("Dashboard"), LayoutDashboard], ["/admin/orders", t("Orders"), ShoppingCart, "view orders"], ["/admin/payments", t("Payments"), CreditCard, "manage payments"],
    ["/admin/vendors", t("Shops and commission"), Store, "view vendors"], ["/admin/withdrawals", t("Withdrawals"), Wallet, "manage withdrawals"], ["/admin/report", t("Commission report"), ChartColumn, "view reports"],
    ["/admin/products", t("Products"), Package, "view products"], ["/admin/categories", t("Categories"), Shapes, "view categories"], ["/admin/brands", t("Brands"), Tags, "view brands"],
    ["/admin/coupons", t("Coupons"), BadgePercent, "manage coupons"], ["/admin/banners", t("Banners"), Image, "manage content"], ["/admin/reviews", t("Reviews"), Star, "manage content"], ["/admin/messages", t("Messages"), Inbox, "manage content"],
    ["/admin/users", t("Users"), Users, "view users"], ["/admin/roles", t("Roles and permissions"), ShieldCheck, "view roles"], ["/admin/areas", t("Areas"), MapPin, "manage areas"], ["/admin/settings", t("Settings"), Settings, "manage settings"], ["/admin/help", t("How to use"), CircleHelp],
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
                    <span class="text-sm">{{ admin ? t('Admin panel') : t('Seller panel') }}</span>
                </Link>
                <button class="grid size-10 place-items-center lg:hidden" :aria-label="t('Close menu')" @click="open = false"><X :size="20" /></button>
            </div>
            <input v-if="admin" v-model="find" type="search" :placeholder="t('Find in menu')" :aria-label="t('Find in menu')" class="mx-4 mb-1 rounded-lg bg-white/10 px-3 py-2 text-white outline-none placeholder:text-[#a9c8bc] focus:bg-white/15" />
            <nav class="flex-1 overflow-y-auto px-2.5 py-1.5" :aria-label="t('Panel')">
                <Link v-for="[url, label, glyph] in items" :key="url" :href="url" class="flex min-h-10.5 items-center gap-3 rounded-lg px-3 font-medium hover:bg-white/10" :class="{ 'bg-sun! text-[#2b1c00]': on(url) }" :aria-current="on(url) ? 'page' : undefined">
                    <component :is="glyph" :size="19" class="shrink-0" />{{ label }}
                </Link>
            </nav>
            <Link href="/logout" method="post" as="button" class="flex items-center gap-3 border-t border-white/15 px-5.5 py-3.5 text-left hover:bg-white/10"><LogOut :size="19" />{{ t("Log out") }}</Link>
        </aside>

        <div class="min-w-0">
            <header class="no-print sticky top-0 z-30 flex items-center gap-1 border-b border-line bg-card px-3 py-1.5 sm:px-6">
                <button class="icon-btn lg:hidden" :aria-label="t('Open menu')" @click="open = true"><Menu :size="22" /></button>
                <Link v-if="admin && me.shop" href="/seller" class="link ml-2">{{ t("My shop") }}</Link>
                <Link v-else-if="!admin && (me.super || me.can.length)" href="/admin" class="link ml-2">{{ t("Admin panel") }}</Link>
                <span class="flex-1" />
                <LangSwitch />
                <a :href="!admin && me.shop?.status === 'approved' ? `/shop/${me.shop.slug}` : '/'" target="_blank" class="icon-btn" :aria-label="t('View the store in a new tab')"><ExternalLink :size="20" /></a>
                <button class="icon-btn" :aria-label="dark ? t('Use light colours') : t('Use dark colours')" @click="toggleTheme"><component :is="dark ? Sun : Moon" :size="20" /></button>
                <Link href="/account/notifications" class="icon-btn" :aria-label="t('Notifications, :unread unread', { unread: me.unread })"><Bell :size="20" /><i v-if="me.unread" class="absolute top-2 right-2 size-2.5 rounded-full border-2 border-card bg-rani" /></Link>
                <Link href="/account/profile" class="ml-1 grid size-10 place-items-center overflow-hidden rounded-full bg-leaf font-sign text-lg font-bold text-leaf-ink" :aria-label="t('Your profile')">
                    <img v-if="me.image" :src="img(me.image)" alt="" class="size-full object-cover" /><template v-else>{{ me.name[0].toUpperCase() }}</template>
                </Link>
            </header>
            <main class="mx-auto max-w-[1200px] p-4 sm:p-6">
                <div v-if="!admin && me.shop && me.shop.status !== 'approved'" class="card mb-5 flex flex-wrap items-center gap-3 border-sun p-4">
                    <Status :value="me.shop.status">{{ { pending: t('Waiting for approval'), rejected: t('Not approved'), suspended: t('Suspended') }[me.shop.status] }}</Status>
                    <p class="flex-1">{{ me.shop.status_note || (me.shop.status === "pending" ? t('You can add products now. Customers will see them once an admin approves your shop.') : t('Your products are hidden from customers. Contact support to sort it out.')) }}</p>
                </div>
                <slot />
            </main>
        </div>
    </div>
    <Flash />
</template>
