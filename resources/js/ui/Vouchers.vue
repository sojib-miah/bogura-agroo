<script setup>
import { ref } from "vue";
import { TicketPercent } from "@lucide/vue";
import { date, money, pct } from "../lib/format";
import { toast } from "../lib/toast";
import { t } from "../lib/i18n";

defineProps({ list: Array });
const copied = ref(null);
const copy = async (code) => {
    try {
        await navigator.clipboard.writeText(code);
        copied.value = code;
        toast(t(":code copied. Enter it in your cart.", { code }));
    } catch {
        toast(t("Your code is :code. Enter it in your cart.", { code }));
    }
};
</script>

<template>
    <ul v-if="list.length" class="flex flex-wrap gap-2.5">
        <li v-for="c in list" :key="c.id" class="flex items-center gap-3 rounded-xl border border-dashed border-leaf bg-leaf-soft py-2 pr-2 pl-3.5">
            <TicketPercent :size="22" class="shrink-0 text-leaf" />
            <span class="leading-tight"><b>{{ t(":type off", { type: c.type === "percent" ? pct(c.value) : money(c.value) }) }}</b><span class="block text-sm text-mute">{{ c.min_order ? t('Spend :minorder', { minorder: money(c.min_order) }) : t('Any order') }}<template v-if="c.max_discount && c.type === 'percent'">{{ t(", up to :maxdiscount", { maxdiscount: money(c.max_discount) }) }}</template><template v-if="c.ends_at">{{ t(", until :endsat", { endsat: date(c.ends_at) }) }}</template></span></span>
            <button type="button" class="btn btn-sm" :aria-label="t('Copy code :code', { code: c.code })" @click="copy(c.code)">{{ copied === c.code ? t('Copied') : c.code }}</button>
        </li>
    </ul>
</template>
