<script setup>
import { ref } from "vue";
import { TicketPercent } from "@lucide/vue";
import { date, money, pct } from "../lib/format";
import { toast } from "../lib/toast";

defineProps({ list: Array });
const copied = ref(null);
const copy = async (code) => {
    try {
        await navigator.clipboard.writeText(code);
        copied.value = code;
        toast(`${code} copied. Enter it in your cart.`);
    } catch {
        toast(`Your code is ${code}. Enter it in your cart.`);
    }
};
</script>

<template>
    <ul v-if="list.length" class="flex flex-wrap gap-2.5">
        <li v-for="c in list" :key="c.id" class="flex items-center gap-3 rounded-xl border border-dashed border-leaf bg-leaf-soft py-2 pr-2 pl-3.5">
            <TicketPercent :size="22" class="shrink-0 text-leaf" />
            <span class="leading-tight"><b>{{ c.type === "percent" ? pct(c.value) : money(c.value) }} off</b><span class="block text-sm text-mute">{{ c.min_order ? `Spend ${money(c.min_order)}` : "Any order" }}<template v-if="c.max_discount && c.type === 'percent'">, up to {{ money(c.max_discount) }}</template><template v-if="c.ends_at">, until {{ date(c.ends_at) }}</template></span></span>
            <button type="button" class="btn btn-sm" :aria-label="`Copy code ${c.code}`" @click="copy(c.code)">{{ copied === c.code ? "Copied" : c.code }}</button>
        </li>
    </ul>
</template>
