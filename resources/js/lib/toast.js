import { ref } from "vue";

export const note = ref(null);
let timer;

export function toast(text, bad = false) {
    clearTimeout(timer);
    note.value = { text, bad };
    timer = setTimeout(() => (note.value = null), bad ? 8000 : 4000);
}

/** For buttons without a form around them: show the first validation error as a message. */
export const complain = (errors) => toast(Object.values(errors)[0], true);
