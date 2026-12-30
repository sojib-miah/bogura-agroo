<script setup>
import { onBeforeUnmount, ref } from "vue";
import { Search } from "@lucide/vue";
import { t } from "../lib/i18n";
import { toast } from "../lib/toast";

/* A search box that shows matches from the server while typing. A barcode scanner types the code and presses Enter,
   so Enter always asks for a fresh answer and takes an exact match. */
const props = defineProps({ url: String, placeholder: String });
const emit = defineEmits(["pick"]);
const q = ref("");
const rows = ref([]);
const open = ref(false);
const at = ref(-1);
let timer, turn = 0;

async function look() {
    clearTimeout(timer);
    const mine = ++turn;
    const reply = await fetch(`${props.url}${props.url.includes("?") ? "&" : "?"}q=${encodeURIComponent(q.value)}`, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } }).catch(() => null);
    if (mine !== turn) return false; // something newer was typed
    if (!reply?.ok) {
        toast(t("Could not search. Check your connection and try again."), true);
        return false;
    }
    rows.value = await reply.json();
    at.value = -1;
    return open.value = true;
}
const type = () => {
    clearTimeout(timer);
    timer = setTimeout(look, 200);
};
function pick(row) {
    clearTimeout(timer);
    turn++;
    emit("pick", row);
    q.value = "";
    open.value = false;
}
async function enter() {
    if (open.value && at.value >= 0) return pick(rows.value[at.value]);
    if (!q.value.trim() || !(await look())) return;
    const exact = rows.value.filter((r) => r.exact);
    if (exact.length === 1 || rows.value.length === 1) pick(exact[0] ?? rows.value[0]);
}
const move = (n) => rows.value.length && (at.value = (at.value + n + rows.value.length) % rows.value.length);
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <div class="relative" @focusout="(e) => !e.currentTarget.contains(e.relatedTarget) && (open = false)">
        <Search :size="18" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-mute" />
        <input v-model="q" type="text" inputmode="search" autocomplete="off" class="input pl-10" :placeholder="placeholder" :aria-label="placeholder" @focus="look" @input="type" @keydown.enter.prevent="enter" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.esc="open = false" />
        <div v-if="open" class="absolute inset-x-0 top-full z-20 mt-1 max-h-80 overflow-y-auto rounded-xl border border-line bg-card p-1 shadow-xl">
            <button v-for="(r, i) in rows" :key="i" type="button" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left hover:bg-soft" :class="{ 'bg-soft': i === at }" @click="pick(r)"><slot :row="r" /></button>
            <p v-if="!rows.length" class="px-3 py-2 text-mute">{{ t("Nothing found.") }}</p>
        </div>
    </div>
</template>
