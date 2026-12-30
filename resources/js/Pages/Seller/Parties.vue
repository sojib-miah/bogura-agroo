<script setup>
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { Download, Plus } from "@lucide/vue";
import { money } from "../../lib/format";
import { t } from "../../lib/i18n";
import Empty from "../../ui/Empty.vue";
import Modal from "../../ui/Modal.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import PartyForm from "../../ui/PartyForm.vue";
import Search from "../../ui/Search.vue";
import Stat from "../../ui/Stat.vue";
import Tabs from "../../ui/Tabs.vue";

const props = defineProps({ people: String, parties: Object, count: Number, due: Number, filters: Object });
const customers = props.people === "customers";
const open = ref(false);
</script>

<template>
    <PageHead :title="customers ? t('Customers') : t('Suppliers')"><Search :filters="filters" :placeholder="t('Name or phone number')" /><button class="btn" @click="open = true"><Plus :size="18" />{{ customers ? t("New customer") : t("New supplier") }}</button></PageHead>
    <div class="mb-4 grid grid-cols-2 gap-3 sm:max-w-lg"><Stat :label="customers ? t('Customers') : t('Suppliers')" :value="count" /><Stat :label="customers ? t('They owe you') : t('You owe them')" :value="money(due)" /></div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><Tabs :value="filters.status" :q="filters.q" :tabs="[['', t('All')], ['due', t('With a due')]]" /><a :href="`/seller/${people}?csv=1${filters.status ? '&status=due' : ''}`" class="link flex items-center gap-1.5"><Download :size="17" />{{ t("Download CSV") }}</a></div>
    <template v-if="parties.data.length">
        <div class="card divide-y divide-line">
            <Link v-for="p in parties.data" :key="p.id" :href="`/seller/${people}/${p.id}`" class="flex items-center gap-3 p-3.5 hover:bg-soft"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-leaf-soft font-sign text-lg font-bold text-leaf">{{ p.name[0].toUpperCase() }}</span><span class="min-w-0 flex-1"><b class="block truncate">{{ p.name }}</b><span class="num block truncate text-sm text-mute">{{ [p.phone, p.address].filter(Boolean).join(" · ") }}</span></span><span class="num text-right"><b :class="{ 'text-rani': p.balance > 0 }">{{ money(Math.abs(p.balance)) }}</b><span class="block text-sm text-mute">{{ p.balance > 0 ? t("Due") : p.balance < 0 ? t("Advance") : t("Settled") }}</span></span></Link>
        </div>
        <Pager :data="parties" />
    </template>
    <Empty v-else :title="t('Nobody here yet')"><p>{{ customers ? t("Add the people who buy from your shop. They do not need an account on the site.") : t("Add the people and companies you buy from.") }}</p></Empty>
    <Modal v-model="open" :title="customers ? t('New customer') : t('New supplier')"><PartyForm :people="people" @done="open = false" /></Modal>
</template>
