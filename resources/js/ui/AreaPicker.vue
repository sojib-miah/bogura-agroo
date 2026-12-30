<script setup>
import { computed, ref, watch } from "vue";
import { Info } from "@lucide/vue";
import { lang, t } from "../lib/i18n";
import Field from "./Field.vue";
import Place from "./Place.vue";

/* A full address, for shops and customers: division, district, then one of upazila, city corporation or pouroshova.
   `form` is the Inertia form that holds the fields. */
const props = defineProps({
    form: Object,
    districts: Object,
    // For a parcel: the house and road are needed too
    delivery: Boolean,
});
const kinds = ["upozilla", "city_corporation", "pouroshova"];
const areas = ref(null);
const failed = ref(false);

const names = (list) => list.map((a) => [a.name, lang === "bn" ? a.bn_name : a.name]).sort((a, b) => a[1].localeCompare(b[1], lang));
const wards = (n) => Array.from({ length: n ?? 0 }, (_, i) => [String(i + 1), t("Ward :n", { n: i + 1 })]);
const lists = computed(() => ({ upozilla: areas.value?.upazilas ?? [], city_corporation: areas.value?.cities ?? [], pouroshova: areas.value?.pouroshovas ?? [] }));
const kind = computed(() => kinds.find((k) => props.form[k]));
const place = computed(() => lists.value[kind.value]?.find((a) => a.name === props.form[kind.value]));
const boxes = computed(() => [["upozilla", t("Upazila")], ["city_corporation", t("City corporation")], ["pouroshova", t("Pouroshova")]].filter(([k]) => lists.value[k].length && (!kind.value || kind.value === k)));
const wardCount = computed(() => (kind.value === "upozilla" ? place.value?.unions?.find((u) => u.name === props.form.union_name)?.wards : place.value?.wards));

const below = () => Object.assign(props.form, { union_name: "", word_number: "" });

async function load() {
    const district = props.form.district;
    areas.value = null;
    failed.value = false;
    if (!district) return;
    try {
        const reply = await fetch(`/areas?district=${encodeURIComponent(district)}`, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } });
        if (!reply.ok) throw reply;
        const found = await reply.json();
        if (district !== props.form.district) return; // changed again meanwhile
        areas.value = found;
        // Drop anything saved earlier as free text that is not in the list
        for (const k of kinds) if (props.form[k] && !lists.value[k].some((a) => a.name === props.form[k])) props.form[k] = "";
        if (props.form.union_name && !place.value?.unions?.some((u) => u.name === props.form.union_name)) props.form.union_name = "";
        if (Number(props.form.word_number) > (wardCount.value || 0)) props.form.word_number = "";
    } catch {
        failed.value = district === props.form.district;
    }
}
const pick = (district) => Object.assign(props.form, { district, upozilla: "", city_corporation: "", pouroshova: "", union_name: "", word_number: "" });
watch(() => props.form.district, load, { immediate: true });
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <Place v-model:division="form.division" :district="form.district" :districts="districts" :errors="form.errors" @update:district="pick" />
        <p v-if="failed" class="text-rani sm:col-span-2" role="alert">{{ t("Could not load the areas.") }} <button type="button" class="link" @click="load">{{ t("Try again") }}</button></p>
        <template v-else-if="areas">
            <p v-if="boxes.length > 1" class="flex items-start gap-2 rounded-xl bg-leaf-soft p-3 text-sm sm:col-span-2"><Info :size="18" class="shrink-0 text-leaf" />{{ t("Choose any one: upazila, city corporation or pouroshova.") }}</p>
            <div v-for="[k, name] in boxes" :key="k" class="grid content-start gap-1.5" :class="{ 'sm:col-span-2': !kind && boxes.length === 3 && k === 'upozilla' }">
                <Field v-model="form[k]" :label="name" type="select" :options="names(lists[k])" :error="form.errors[k]" @change="below"><option value="">{{ t("Choose") }}</option></Field>
                <button v-if="kind" type="button" class="link justify-self-start text-sm" @click="form[k] = ''; below();">{{ t("Choose a different kind of place") }}</button>
            </div>
            <Field v-if="kind === 'upozilla' && place" v-model="form.union_name" :label="t('Union')" type="select" :options="names(place.unions)" :error="form.errors.union_name" @change="form.word_number = ''"><option value="">{{ t("Choose") }}</option></Field>
            <Field v-if="wardCount" v-model="form.word_number" :label="t('Ward')" type="select" :options="wards(wardCount)" :error="form.errors.word_number"><option value="">{{ t("Choose") }}</option></Field>
        </template>
        <p v-else-if="form.district" class="text-mute sm:col-span-2">{{ t("Loading areas") }}</p>
        <Field v-model="form.address" class="sm:col-span-2" :label="delivery ? t('House, road and area') : t('Village, area or road')" v-bind="delivery ? { required: true, autocomplete: 'street-address' } : {}" :error="form.errors.address" />
    </div>
</template>
