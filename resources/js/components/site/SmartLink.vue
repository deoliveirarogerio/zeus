<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Link vindo do painel: caminho do site navega pelo Inertia; endereço http(s) vira link comum. */
const props = defineProps<{ href: string }>();

const external = computed(() => /^https?:\/\//i.test(props.href));
</script>

<template>
    <a v-if="external" :href="href" target="_blank" rel="noopener"><slot /></a>
    <Link v-else :href="href"><slot /></Link>
</template>
