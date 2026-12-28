<script setup>
defineProps({ label: String, value: [String, Number], note: String });
</script>

<template>
    <div class="card p-4"><p class="text-mute">{{ label }}</p><p class="num mt-0.5 font-sign text-2xl font-bold">{{ typeof value === "number" ? num(value) : value }}</p><p v-if="note" class="text-sm text-mute">{{ note }}</p></div>
</template>
