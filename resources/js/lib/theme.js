import { ref } from "vue";

export const dark = ref(document.documentElement.classList.contains("dark"));

export function toggleTheme() {
    dark.value = !dark.value;
    document.documentElement.classList.toggle("dark", dark.value);
    localStorage.theme = dark.value ? "dark" : "light";
}
