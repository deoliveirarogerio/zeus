<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

withDefaults(defineProps<{ text?: string; label?: string; href?: string }>(), {
    text: 'Procurando o produto certo?',
    label: 'Solicitar orçamento',
    href: '/orcamento',
});
</script>

<template>
    <section class="site-container">
        <div class="flex flex-wrap items-center justify-between gap-4 bg-white px-8 py-6 shadow-card">
            <p class="text-lg font-bold">{{ text }}</p>
            <Link :href="href" class="btn">{{ label }}</Link>
        </div>
    </section>
</template>
