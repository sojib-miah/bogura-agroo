<script setup>
import { Link, usePage } from "@inertiajs/vue3";
import { t } from "../lib/i18n";
const page = usePage();
const links = [["/account/orders", t("Orders")], ["/account/wishlist", t("Wishlist")], ["/account/following", t("Following")], ["/account/messages", t("Messages")], ["/account/notifications", t("Notifications")], ["/account/profile", t("Profile")]];
</script>

<template>
    <div class="wrap pt-6">
        <nav class="no-bar -mx-1 mb-5 flex items-center gap-1.5 overflow-x-auto p-1" :aria-label="t('Account')">
            <Link v-for="[url, text] in links" :key="url" :href="url" class="chip" :class="{ 'chip-on': page.url.startsWith(url) }">{{ text }}</Link>
            <Link v-if="page.props.auth.user.shop" href="/seller" class="chip">{{ t("My shop") }}</Link>
            <Link v-if="page.props.auth.user.super || page.props.auth.user.can.length" href="/admin" class="chip">{{ t("Admin panel") }}</Link>
            <Link href="/logout" method="post" as="button" class="chip text-rani md:hidden!">{{ t("Log out") }}</Link>
        </nav>
        <slot />
    </div>
</template>
