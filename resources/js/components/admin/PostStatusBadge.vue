<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string; label: string; visible: boolean }>();

const tone = computed(() => {
    if (props.visible) return 'bg-emerald-50 text-emerald-800';
    if (props.status === 'scheduled') return 'bg-sky-50 text-sky-800';
    if (props.status === 'draft') return 'bg-muted text-mute';
    return 'bg-amber-50 text-amber-900';
});
</script>

<template>
    <span :class="['inline-block px-2 py-0.5 text-xs font-bold', tone]">{{ label }}</span>
</template>
