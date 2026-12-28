import { ref, watch } from "vue";
import { toast } from "./toast";
import { t } from "./i18n";

/* Products picked for comparison. They live in this browser, so no login is needed. */
const KEY = "compare", MAX = 4;
let saved = [];
try {
    saved = JSON.parse(localStorage.getItem(KEY) ?? "[]").map(Number).filter(Boolean).slice(0, MAX);
} catch {
    /* unreadable: start empty */
}
export const picked = ref(saved);
watch(picked, (ids) => localStorage.setItem(KEY, JSON.stringify(ids)));

export function toggleCompare(id) {
    if (picked.value.includes(id)) return (picked.value = picked.value.filter((x) => x !== id));
    if (picked.value.length >= MAX) return toast(t("You can compare :max products at a time.", { max: MAX }), true);
    picked.value = [...picked.value, id];
}
export const compareUrl = (ids) => (ids.length ? `/compare?ids=${ids.join(",")}` : "/compare");
