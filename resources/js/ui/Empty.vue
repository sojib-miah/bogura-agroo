<script setup>
import { PackageOpen } from "@lucide/vue";
defineProps({ title: String });
</script>

<template>
    <div class="card grid justify-items-center gap-3 px-6 py-14 text-center">
        <PackageOpen :size="44" :stroke-width="1.3" class="text-leaf" />
        <h2 class="text-xl">{{ title }}</h2>
        <div class="max-w-md text-mute"><slot /></div>
    </div>
</template>
