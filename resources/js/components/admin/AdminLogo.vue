<script setup lang="ts">
import logoUrl from '../../../images/logo-zeus.webp';

withDefaults(defineProps<{ class?: string }>(), { class: 'h-8 w-auto' });
</script>

<template>
    <img :src="logoUrl" alt="Zeus Comandos" width="513" height="295" :class="$props.class" />
</template>
