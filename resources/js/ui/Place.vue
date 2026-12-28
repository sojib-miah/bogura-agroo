<script setup>
import { computed } from "vue";
import Field from "./Field.vue";

// Division and district, kept in step with each other
const division = defineModel("division");
const district = defineModel("district");
const props = defineProps({ districts: Object, errors: { type: Object, default: () => ({}) } });
const list = computed(() => props.districts[division.value] ?? []);
</script>

<template>
    <Field v-model="division" :label="t('Division')" type="select" required :options="Object.keys(districts).map((d) => [d, t(d)])" :error="errors.division" @change="district = ''">
        <option value="" disabled>{{ t("Choose") }}</option>
    </Field>
    <Field v-model="district" :label="t('District')" type="select" required :options="list.map((d) => [d, t(d)])" :disabled="!division" :error="errors.district">
        <option value="" disabled>{{ division ? t('Choose') : t('Choose a division first') }}</option>
    </Field>
</template>
