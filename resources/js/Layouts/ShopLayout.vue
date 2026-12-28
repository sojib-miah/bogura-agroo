<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Bell, Heart, House, LayoutGrid, LogOut, Menu, MessageCircle, Moon, Scale, Search, ShoppingBag, Store, Sun, User, X } from "@lucide/vue";
import { icon } from "../lib/icons";
import { clean, img, money } from "../lib/format";
import { compareUrl, picked } from "../lib/compare";
import { dark, toggleTheme } from "../lib/theme";
import Flash from "../ui/Flash.vue";
import LangSwitch from "../ui/LangSwitch.vue";
import Pic from "../ui/Pic.vue";
import ScrollRow from "../ui/ScrollRow.vue";
import { t } from "../lib/i18n";

const page = usePage();
const me = computed(() => page.props.auth?.user);
const site = computed(() => page.props.site ?? {});
const path = computed(() => page.url.split("?")[0]);

/* Search with live suggestions */
const q = ref(new URLSearchParams(location.search).get("q") ?? "");
const found = ref([]);
const looking = ref(false);
let timer, request;
watch(q, (term) => {
    clearTimeout(timer);
    request?.abort();
    if (term.trim().length < 2) return (found.value = []);
    timer = setTimeout(async () => {
        request = new AbortController();
        try {
            const res = await fetch(`/suggest?q=${encodeURIComponent(term)}`, { signal: request.signal });
            if (res.ok) found.value = await res.json();
        } catch {
            /* a newer search replaced this one */
        }
    }, 220);
});
const search = () => {
    looking.value = false;
    router.get("/products", clean({ q: q.value.trim() }));
};

/* Account menu */
const menu = ref(false);
const account = ref(null);
const shelf = ref(false); // the panel with every category
const header = ref(null);
const outside = (e) => {
    if (!account.value?.contains(e.target)) menu.value = false;
    if (!header.value?.contains(e.target)) shelf.value = false;
};
onMounted(() => document.addEventListener("click", outside));
onUnmounted(() => {
    document.removeEventListener("click", outside);
    stop();
});
const stop = router.on("navigate", () => {
    menu.value = looking.value = shelf.value = false;
    if (!location.pathname.startsWith("/products")) q.value = "";
});

const work = computed(() => (me.value?.can?.length || me.value?.super ? ["/admin", t("Admin panel")] : me.value?.shop ? ["/seller", t("My shop")] : null));
const tabs = computed(() => [
    ["/", t("Home"), House],
    ["/products", t("Products"), LayoutGrid],
    ["/shops", t("Shops"), Store],
    ["/cart", t("Cart"), ShoppingBag],
    [me.value ? "/account" : "/login", me.value ? t("Account") : t("Log in"), User],
]);
</script>

<template>
    <a href="#main" class="sr-only z-50 focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:rounded-lg focus:bg-sun focus:px-4 focus:py-2 focus:text-black">{{ t("Skip to content") }}</a>

    <component :is="!site.notice_link ? 'p' : /^https?:/.test(site.notice_link) ? 'a' : Link" v-if="site.notice" :href="site.notice_link || undefined" class="no-print block bg-sun px-4 py-1.5 text-center text-sm font-semibold text-[#2b1c00]">{{ site.notice }}</component>

    <header ref="header" class="no-print sticky top-0 z-40 border-b border-line bg-card" @keydown.esc="shelf = false">
        <!-- Above the category row, so the account menu and search results open over it -->
        <div class="wrap relative z-10 flex flex-wrap items-center gap-x-3 gap-y-2 py-2.5 md:flex-nowrap md:gap-x-5">
            <button class="icon-btn -mr-2 -ml-2.5 md:hidden!" :aria-label="t('All categories')" :aria-expanded="shelf" @click="shelf = !shelf"><component :is="shelf ? X : Menu" :size="22" /></button>
            <Link href="/" class="flex min-w-0 items-center gap-2.5 max-md:flex-1 md:shrink-0">
                <img v-if="site.logo" :src="img(site.logo)" :alt="site.name" class="h-10 w-auto" />
                <template v-else>
                    <img :src="'/favicon.svg'" alt="" class="size-9 shrink-0" />
                    <span class="truncate font-sign text-lg leading-tight sm:text-[22px] font-extrabold">{{ site.name }}</span>
                </template>
            </Link>

            <form class="relative order-last w-full md:order-none md:flex-1" role="search" @submit.prevent="search" @focusin="looking = true" @focusout="(e) => !e.currentTarget.contains(e.relatedTarget) && (looking = false)" @keydown.esc="looking = false">
                <input v-model="q" type="search" class="input pr-14" :placeholder="t('Search products, brands and shops')" :aria-label="t('Search products, brands and shops')" autocomplete="off" />
                <button class="absolute inset-y-1 right-1 grid w-11 place-items-center rounded-lg bg-sun text-[#2b1c00]" :aria-label="t('Search')"><Search :size="19" /></button>
                <div v-if="looking && found.length" class="card absolute inset-x-0 top-full mt-2 overflow-hidden shadow-xl">
                    <Link v-for="p in found" :key="p.id" :href="`/product/${p.slug}`" class="flex items-center gap-3 px-3 py-2 hover:bg-soft focus:bg-soft">
                        <span class="size-11 shrink-0 overflow-hidden rounded-lg"><Pic :src="p.thumbnail" :icon="p.icon" :tone="p.shop.id" /></span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ p.name }}</span><span class="block truncate text-sm text-mute">{{ p.shop.name }}</span></span>
                        <span class="num font-sign font-bold">{{ money(p.price) }}</span>
                    </Link>
                </div>
            </form>

            <div class="flex items-center">
                <LangSwitch />
                <button class="icon-btn max-md:hidden!" :aria-label="dark ? t('Use light colours') : t('Use dark colours')" @click="toggleTheme"><component :is="dark ? Sun : Moon" :size="21" /></button>
                <Link v-if="me" href="/account/notifications" class="icon-btn" :aria-label="t('Notifications, :unread unread', { unread: me.unread })">
                    <Bell :size="21" /><i v-if="me.unread" class="absolute top-2 right-2 size-2.5 rounded-full border-2 border-card bg-rani" />
                </Link>
                <Link v-if="me" href="/account/wishlist" class="icon-btn hidden! sm:grid!" :aria-label="t('Wishlist')"><Heart :size="21" /></Link>
                <Link href="/cart" class="icon-btn hidden! md:grid!" :aria-label="t('Cart, :cartcount items', { cartcount: page.props.cartCount })">
                    <ShoppingBag :size="21" />
                    <b v-if="page.props.cartCount" class="num absolute top-0.5 right-0 grid h-5 min-w-5 place-items-center rounded-full bg-sun px-1 text-xs text-[#2b1c00]">{{ num(page.props.cartCount) }}</b>
                </Link>
                <div v-if="me" ref="account" class="relative ml-1">
                    <button class="grid size-10 place-items-center overflow-hidden rounded-full bg-leaf font-sign text-lg font-bold text-leaf-ink" :aria-label="t('Your account')" :aria-expanded="menu" @click="menu = !menu">
                        <img v-if="me.image" :src="img(me.image)" alt="" class="size-full object-cover" /><template v-else>{{ me.name[0].toUpperCase() }}</template>
                    </button>
                    <div v-if="menu" class="card absolute right-0 mt-2 w-60 p-1.5 shadow-xl">
                        <p class="border-b border-line px-3 pt-1 pb-2.5"><b class="block truncate">{{ me.name }}</b><span class="block truncate text-sm text-mute">{{ me.contact }}</span></p>
                        <Link v-if="work" :href="work[0]" class="mt-1 block rounded-lg px-3 py-2 font-semibold text-leaf hover:bg-soft">{{ work[1] }}</Link>
                        <Link href="/account/orders" class="block rounded-lg px-3 py-2 hover:bg-soft">{{ t("Orders") }}</Link>
                        <Link href="/account/wishlist" class="block rounded-lg px-3 py-2 hover:bg-soft">{{ t("Wishlist") }}</Link>
                        <Link href="/account/profile" class="block rounded-lg px-3 py-2 hover:bg-soft">{{ t("Profile and addresses") }}</Link>
                        <Link href="/logout" method="post" as="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-rani hover:bg-soft"><LogOut :size="17" />{{ t("Log out") }}</Link>
                    </div>
                </div>
                <Link v-else href="/login" class="btn btn-sm ml-2 max-md:hidden!">{{ t("Log in") }}</Link>
            </div>
        </div>

        <nav class="border-t border-line max-md:hidden" :aria-label="t('Categories')">
            <div class="wrap flex gap-6 text-[15px] font-medium">
                <button class="flex shrink-0 items-center gap-1.5 py-2.5 whitespace-nowrap hover:text-leaf" :aria-expanded="shelf" @click="shelf = !shelf"><component :is="shelf ? X : Menu" :size="18" />{{ t("Categories") }}</button>
                <ScrollRow>
                    <Link v-for="[url, text] in [['/products', t('All products')], ['/shops', t('Shops')], ['/products?deals=1', t('Deals')]]" :key="url" :href="url" class="py-2.5 whitespace-nowrap hover:text-leaf">{{ text }}</Link>
                    <i class="my-3 w-px shrink-0 bg-line" />
                    <Link v-for="c in page.props.categories" :key="c.id" :href="`/products?category=${c.slug}`" class="flex items-center gap-1.5 py-2.5 whitespace-nowrap text-mute hover:text-leaf"><component :is="icon(c.icon)" :size="17" />{{ c.name }}</Link>
                </ScrollRow>
            </div>
        </nav>

        <nav v-if="shelf" class="absolute inset-x-0 top-full max-h-[70dvh] overflow-y-auto border-y border-line bg-card shadow-xl" :aria-label="t('All categories')">
            <div class="wrap grid grid-cols-2 gap-x-6 gap-y-5 py-5 sm:grid-cols-3 lg:grid-cols-4">
                <div v-for="c in page.props.categories" :key="c.id">
                    <Link :href="`/products?category=${c.slug}`" class="flex items-center gap-2 py-1 font-semibold hover:text-leaf"><component :is="icon(c.icon)" :size="19" class="shrink-0 text-leaf" />{{ c.name }}</Link>
                    <Link v-for="k in c.children" :key="k.id" :href="`/products?category=${k.slug}`" class="block py-1 pl-7 text-mute hover:text-leaf">{{ k.name }}</Link>
                </div>
                <button class="col-span-full flex min-h-11 items-center gap-2 border-t border-line pt-3 font-semibold md:hidden" @click="toggleTheme"><component :is="dark ? Sun : Moon" :size="19" />{{ dark ? t('Use light colours') : t('Use dark colours') }}</button>
            </div>
        </nav>
    </header>

    <main id="main" class="min-h-[60vh] pb-16"><slot /></main>

    <footer class="no-print bg-[#0a3d2f] text-[#d5e8e0]" :class="site.whatsapp || picked.length ? 'pb-36 md:pb-18' : 'pb-20 md:pb-0'">
        <div class="wrap grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr_1.2fr]">
            <div>
                <p class="font-sign text-2xl font-bold text-white">{{ site.name }}</p>
                <p class="mt-1 max-w-xs">{{ t(site.tagline) }}</p>
                <Link href="/sell" class="btn-sun mt-4">{{ t("Open a shop") }}</Link>
            </div>
            <nav :aria-label="t('Shopping')" class="grid content-start gap-2">
                <b class="text-white">{{ t("Shopping") }}</b>
                <Link href="/products" class="hover:text-white">{{ t("All products") }}</Link>
                <Link href="/shops" class="hover:text-white">{{ t("Shops") }}</Link>
                <Link href="/track" class="hover:text-white">{{ t("Track an order") }}</Link>
                <Link href="/compare" class="hover:text-white">{{ t("Compare products") }}</Link>
                <Link href="/page/returns" class="hover:text-white">{{ t("Returns and refunds") }}</Link>
                <Link href="/help" class="hover:text-white">{{ t("How to use this site") }}</Link>
            </nav>
            <nav :aria-label="t('About')" class="grid content-start gap-2">
                <b class="text-white">{{ t("About") }}</b>
                <Link href="/page/about" class="hover:text-white">{{ t("About us") }}</Link>
                <Link href="/contact" class="hover:text-white">{{ t("Contact") }}</Link>
                <Link href="/page/terms" class="hover:text-white">{{ t("Terms") }}</Link>
                <Link href="/page/privacy" class="hover:text-white">{{ t("Privacy") }}</Link>
            </nav>
            <address class="grid content-start gap-2 not-italic">
                <b class="text-white">{{ t("Reach us") }}</b>
                <a v-if="site.phone" :href="`tel:${site.phone}`" class="hover:text-white">{{ site.phone }}</a>
                <a v-if="site.email" :href="`mailto:${site.email}`" class="hover:text-white">{{ site.email }}</a>
                <a v-if="site.whatsapp" :href="`https://wa.me/${site.whatsapp.replace(/\D/g, '')}`" class="hover:text-white">{{ t("WhatsApp") }}</a>
                <a v-if="site.facebook" :href="site.facebook" class="hover:text-white">{{ t("Facebook") }}</a>
                <span v-if="site.address">{{ t(site.address) }}</span>
            </address>
        </div>
        <div class="border-t border-white/15"><div class="wrap flex flex-wrap items-center justify-between gap-x-6 gap-y-1 py-4 text-sm">
            <p>© {{ num(new Date().getFullYear()) }} {{ site.name }}</p>
            <p>{{ t("Design and development:") }} <a href="https://sojib.comitsbd.com" target="_blank" rel="noopener" class="font-semibold text-white underline-offset-4 hover:underline">Md Sojib</a></p>
        </div></div>
    </footer>

    <div v-if="!path.startsWith('/account/messages')" class="no-print pointer-events-none fixed inset-x-4 bottom-20 z-30 flex items-end justify-end gap-2.5 md:bottom-5">
        <div v-if="picked.length && path !== '/compare'" class="pointer-events-auto mr-auto flex items-center rounded-full bg-ink pl-4 text-bg shadow-lg">
            <Link :href="compareUrl(picked)" class="flex min-h-11 items-center gap-2 font-semibold"><Scale :size="18" />{{ t("Compare :picked", { picked: picked.length }) }}</Link>
            <button class="grid size-11 place-items-center" :aria-label="t('Clear the comparison')" @click="picked = []"><X :size="17" /></button>
        </div>
        <a v-if="site.whatsapp" :href="`https://wa.me/${site.whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener" class="pointer-events-auto grid size-13 place-items-center rounded-full bg-[#128c4b] text-white shadow-lg" :aria-label="t('Chat with us on WhatsApp')"><MessageCircle :size="25" /></a>
    </div>

    <nav class="no-print fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-line bg-card pb-[env(safe-area-inset-bottom)] md:hidden" :aria-label="t('Main')">
        <Link v-for="[url, text, glyph] in tabs" :key="url" :href="url" class="relative grid justify-items-center gap-0.5 py-2 text-xs font-medium" :class="(url === '/' ? path === '/' : path.startsWith(url)) ? 'text-leaf' : 'text-mute'">
            <component :is="glyph" :size="21" />{{ text }}
            <b v-if="url === '/cart' && page.props.cartCount" class="num absolute top-1 left-1/2 ml-1.5 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-sun px-1 text-[11px] text-[#2b1c00]">{{ num(page.props.cartCount) }}</b>
        </Link>
    </nav>
    <Flash />
</template>
