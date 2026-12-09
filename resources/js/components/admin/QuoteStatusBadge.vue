<script setup lang="ts">
const props = defineProps<{ status: string; label: string }>();

const styles: Record<string, string> = {
    new: 'bg-sky-100 text-sky-900',
    in_analysis: 'bg-amber-50 text-amber-900',
    sent: 'bg-violet-50 text-violet-900',
    negotiating: 'bg-orange-50 text-orange-900',
    won: 'bg-emerald-50 text-emerald-900',
    lost: 'bg-muted text-mute',
};
</script>

<template>
    <span :class="['inline-block whitespace-nowrap px-2 py-0.5 text-xs font-bold', styles[props.status] ?? 'bg-muted text-mute']">{{ label }}</span>
</template>
