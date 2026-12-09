<script setup lang="ts">
import { Facebook, Instagram, Linkedin, Twitter, Youtube } from 'lucide-vue-next';

export type SocialNetwork = 'facebook' | 'instagram' | 'linkedin' | 'youtube' | 'x';

defineProps<{ network: SocialNetwork; class?: string }>();

const icons = { facebook: Facebook, instagram: Instagram, linkedin: Linkedin, youtube: Youtube, x: Twitter };
</script>

<template>
    <component :is="icons[network]" :class="$props.class" :stroke-width="1.75" aria-hidden="true" />
</template>
