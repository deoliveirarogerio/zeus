<script setup lang="ts">
import SmartLink from '@/components/site/SmartLink.vue';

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
            <SmartLink :href="href" class="btn">{{ label }}</SmartLink>
        </div>
    </section>
</template>
