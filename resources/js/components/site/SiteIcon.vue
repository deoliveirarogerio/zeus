<script setup lang="ts">
import { Cpu, DraftingCompass, Headset, ShieldCheck, Truck, Users } from 'lucide-vue-next';

/** Ícones nomeados usados no conteúdo (serviços, diferenciais). */
const icons = { users: Users, shield: ShieldCheck, headset: Headset, truck: Truck, cpu: Cpu, drafting: DraftingCompass };

defineProps<{ name: string; class?: string }>();
</script>

<template>
    <component :is="icons[name as keyof typeof icons] ?? Cpu" :class="$props.class" :stroke-width="1.25" aria-hidden="true" />
</template>
