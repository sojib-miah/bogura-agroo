<script setup>
import { computed } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { Ban, Clock, Eye, FileText, HandCoins, Info, KeyRound, Lock, MapPin, MessageCircle, MessagesSquare, Package, PackageCheck, Phone, RotateCcw, Scale, ShieldCheck, Store, Truck } from "@lucide/vue";
import { num, t } from "../../lib/i18n";

const props = defineProps({ name: String, title: String, text: Object, stats: Object });
const site = computed(() => usePage().props.site);

const pages = [["about", t("About us"), Info], ["returns", t("Returns and refunds"), RotateCcw], ["terms", t("Terms of service"), Scale], ["privacy", t("Privacy policy"), ShieldCheck]];
const glyph = computed(() => pages.find(([key]) => key === props.name)[2]);

// The page in four lines. Only next to the ready text: an admin's own text may say something else.
const short = {
    returns: [[Clock, t("Check the return time"), t("Each product page shows it")], [MessagesSquare, t("Ask from your order"), t("Press Return items and say why")], [PackageCheck, t("The shop answers"), t("Then you send the items back")], [HandCoins, t("Get your money back"), t("From whoever received it")]],
    terms: [[Store, t("You buy from the shop"), t("Its name is on every product")], [HandCoins, t("No hidden costs"), t("See the full total before you order")], [KeyRound, t("Keep your PIN secret"), t("We never ask for it")], [Ban, t("No fake or illegal goods"), t("We remove shops that sell them")]],
    privacy: [[Lock, t("Nobody can read your password"), t("Not even our own team")], [Truck, t("The shop gets your address"), t("Only so it can deliver")], [Eye, t("We do not sell your information"), t("To anyone")], [FileText, t("Ask for a copy"), t("Or ask us to correct it")]],
};
const tiles = computed(() => (props.text.ready && short[props.name]) || []);
const numbers = computed(() => props.stats && [[Store, props.stats.shops, t("open shops")], [Package, props.stats.products, t("products on sale")], [MapPin, props.stats.districts, t("districts with a shop")]]);
</script>

<template>
    <Head :title="title" />
    <div class="bg-[#0a3d2f] text-[#d5e8e0]" :class="{ 'pb-14': tiles.length || numbers }">
        <div class="wrap py-9 sm:py-12">
            <nav class="no-bar -mx-1 mb-8 flex gap-2 overflow-x-auto p-1" :aria-label="t('Information')">
                <Link v-for="[key, label] in pages" :key="key" :href="`/page/${key}`" class="rounded-full border px-4 py-1.5 text-sm font-semibold whitespace-nowrap transition" :class="key === name ? 'border-[#ffc445] bg-[#ffc445] text-[#2b1c00]' : 'border-white/25 hover:border-white/70 hover:text-white'" :aria-current="key === name ? 'page' : undefined">{{ label }}</Link>
            </nav>
            <div class="flex items-start gap-5 sm:gap-7">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-[#ffc445] text-[#2b1c00] max-sm:hidden sm:size-20"><component :is="glyph" :size="38" :stroke-width="1.7" aria-hidden="true" /></span>
                <div class="min-w-0">
                    <h1 class="text-4xl text-white sm:text-5xl">{{ title }}</h1>
                    <div v-if="text.sections.length && text.intro" class="lead prose-text mt-3 max-w-[62ch] text-lg" v-html="text.intro" />
                </div>
            </div>
        </div>
    </div>

    <div class="wrap">
        <dl v-if="numbers" class="card relative -mt-14 grid grid-cols-3 divide-x divide-line shadow-lg">
            <div v-for="[pic, n, label] in numbers" :key="label" class="flex flex-col items-center gap-x-4 px-2 py-5 text-center sm:flex-row sm:justify-center sm:text-left">
                <component :is="pic" :size="30" :stroke-width="1.6" class="text-leaf" aria-hidden="true" />
                <div class="flex flex-col-reverse"><dt class="text-sm text-mute">{{ label }}</dt><dd class="num font-sign text-3xl font-bold">{{ num(n) }}</dd></div>
            </div>
        </dl>
        <component :is="name === 'returns' ? 'ol' : 'ul'" v-else-if="tiles.length" class="relative -mt-14 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <li v-for="([pic, head, note], i) in tiles" :key="head" class="card flex items-start gap-3.5 p-4 shadow-lg lg:flex-col">
                <span class="relative grid size-11 shrink-0 place-items-center rounded-xl bg-leaf-soft text-leaf"><component :is="pic" :size="22" aria-hidden="true" /><b v-if="name === 'returns'" class="num absolute -top-2 -right-2 grid size-5.5 place-items-center rounded-full bg-sun text-xs text-[#2b1c00]">{{ num(i + 1) }}</b></span>
                <div><b class="block font-sign text-lg leading-tight">{{ head }}</b><span class="text-mute">{{ note }}</span></div>
            </li>
        </component>

        <div class="mt-9 grid items-start gap-8 lg:grid-cols-[250px_minmax(0,1fr)] lg:gap-12">
            <aside v-if="text.sections.length" class="lg:sticky lg:top-36">
                <nav class="card grid gap-0.5 p-2.5" :aria-label="t('Contents')">
                    <b class="px-3 pt-1 pb-1.5 text-sm text-mute">{{ t("On this page") }}</b>
                    <a v-for="(s, i) in text.sections" :key="i" :href="`#part-${i + 1}`" class="rounded-lg px-3 py-1.5 hover:bg-soft hover:text-leaf">{{ s.title }}</a>
                </nav>
            </aside>
            <article class="min-w-0" :class="{ 'lg:col-span-2': !text.sections.length }">
                <div v-if="!text.sections.length" class="card prose-text max-w-[80ch] p-5 sm:p-8" v-html="text.intro" />
                <div v-else class="card divide-y divide-line">
                    <section v-for="(s, i) in text.sections" :id="`part-${i + 1}`" :key="i" class="scroll-mt-36 p-5 sm:p-8">
                        <h2 class="mb-3 flex items-baseline gap-3 text-2xl"><span v-if="name === 'terms'" class="num text-leaf">{{ num(i + 1) }}.</span>{{ s.title }}</h2>
                        <div class="prose-text max-w-[72ch]" v-html="s.html" />
                    </section>
                </div>

                <section class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-4 rounded-2xl bg-leaf-soft p-5 sm:p-7">
                    <template v-if="name === 'about'">
                        <div class="min-w-56 flex-1"><h2 class="text-2xl">{{ t("Come and join the market") }}</h2><p class="mt-1 text-mute">{{ t("Look around the shops, or open your own for free.") }}</p></div>
                        <div class="flex flex-wrap gap-2.5"><Link href="/shops" class="btn-line">{{ t("See the shops") }}</Link><Link href="/sell" class="btn">{{ t("Open a shop") }}</Link></div>
                    </template>
                    <template v-else>
                        <div class="min-w-56 flex-1"><h2 class="text-2xl">{{ t("Still have a question?") }}</h2><p class="mt-1 text-mute">{{ t("Write to us and we will get back to you.") }}</p></div>
                        <div class="flex flex-wrap gap-2.5"><a v-if="site.phone" :href="`tel:${site.phone}`" class="btn-line"><Phone :size="18" />{{ site.phone }}</a><Link href="/contact" class="btn"><MessageCircle :size="18" />{{ t("Contact us") }}</Link></div>
                    </template>
                </section>
            </article>
        </div>
    </div>
</template>

<style scoped>
.lead :deep(a) { color: #ffc445; }
</style>
