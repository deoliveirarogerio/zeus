<script setup lang="ts">
withDefaults(defineProps<{ active: boolean; activeLabel?: string; inactiveLabel?: string }>(), {
    activeLabel: 'Ativo',
    inactiveLabel: 'Inativo',
});
</script>

<template>
    <span :class="['inline-block px-2 py-0.5 text-xs font-bold', active ? 'bg-emerald-50 text-emerald-800' : 'bg-muted text-mute']">
        {{ active ? activeLabel : inactiveLabel }}
    </span>
</template>
