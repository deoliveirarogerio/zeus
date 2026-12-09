<script setup lang="ts">
import type { Option } from '@/types';

defineProps<{ id: string; label: string; allLabel: string; options: Option[] }>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid gap-1">
        <label :for="id" class="text-sm font-bold">{{ label }}</label>
        <select :id="id" v-model="model" class="w-full border border-slate-300 bg-white px-3 py-2.5 text-base focus:border-brand">
            <option value="">{{ allLabel }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
    </div>
</template>
