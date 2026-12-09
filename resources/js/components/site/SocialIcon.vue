<script setup lang="ts">
import { Facebook, Instagram, Linkedin, Youtube } from 'lucide-vue-next';

defineProps<{ network: 'facebook' | 'instagram' | 'linkedin' | 'youtube'; class?: string }>();

const icons = { facebook: Facebook, instagram: Instagram, linkedin: Linkedin, youtube: Youtube };
</script>

<template>
    <component :is="icons[network]" :class="$props.class" :stroke-width="1.75" aria-hidden="true" />
</template>
