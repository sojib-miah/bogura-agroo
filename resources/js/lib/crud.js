import { ref } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import { complain } from "./toast";
import { t } from "./i18n";

/** State for a list page with one add/edit dialog. `blank` holds the empty form; files start as null. */
export function useCrud(base, blank, saved = () => {}) {
    const open = ref(false);
    const row = ref(null);
    const form = useForm({ ...blank });

    const edit = (item = null) => {
        row.value = item;
        form.clearErrors();
        for (const key in blank) {
            // A null default marks a file field: never fill it with the saved path
            form[key] = item && blank[key] !== null ? (item[key] ?? blank[key]) : blank[key];
        }
        open.value = true;
    };
    const save = () => form.post(row.value ? `${base}/${row.value.id}` : base, { preserveScroll: true, onSuccess: () => { open.value = false; saved(form); } });
    const remove = (item, name) => confirm(t("Delete “:name”?", { name })) && router.delete(`${base}/${item.id}`, { preserveScroll: true, onError: complain });

    return { open, row, form, edit, save, remove };
}
