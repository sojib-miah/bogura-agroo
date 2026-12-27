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
    <Field v-model="division" label="Division" type="select" required :options="Object.keys(districts)" :error="errors.division" @change="district = ''">
        <option value="" disabled>Choose</option>
    </Field>
    <Field v-model="district" label="District" type="select" required :options="list" :disabled="!division" :error="errors.district">
        <option value="" disabled>{{ division ? "Choose" : "Choose a division first" }}</option>
    </Field>
</template>
