<script setup lang="ts">
import ProductCard, { type ProductCardData } from '@/components/site/ProductCard.vue';

defineProps<{
    products: ProductCardData[];
    eyebrow?: string;
    title?: string;
}>();
</script>

<template>
    <section class="site-container py-16">
        <template v-if="title">
            <p v-if="eyebrow" class="eyebrow text-center">{{ eyebrow }}</p>
            <h2 class="title mt-1 text-center">{{ title }}</h2>
        </template>
        <div :class="['grid grid-cols-2 border-l border-t border-slate-200 lg:grid-cols-4', title ? 'mt-10' : '']">
            <ProductCard v-for="product in products" :key="product.url" :product="product" />
        </div>
    </section>
</template>
