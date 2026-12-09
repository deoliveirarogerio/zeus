<script setup lang="ts">
import AddToQuoteButton from '@/components/site/quote/AddToQuoteButton.vue';
import { Link } from '@inertiajs/vue3';

export interface ProductCardData {
    id: number;
    sku?: string | null;
    slug: string;
    name: string;
    summary?: string;
    image: string;
    url: string;
    category?: string | null;
}

defineProps<{ product: ProductCardData }>();
</script>

<template>
    <article class="group flex flex-col border-b border-r border-slate-200 p-4 text-center sm:p-6">
        <Link :href="product.url" class="block" :aria-label="product.name">
            <img
                :src="product.image"
                :alt="product.name"
                width="600"
                height="600"
                loading="lazy"
                class="mx-auto aspect-square w-full max-w-40 object-contain transition group-hover:scale-105"
            />
        </Link>
        <h3 class="mt-4 text-base font-bold">
            <Link :href="product.url" class="hover:text-brand-dark">{{ product.name }}</Link>
        </h3>
        <Link :href="product.url" class="mt-2 block text-sm text-brand-dark hover:underline">ver mais</Link>
        <AddToQuoteButton :product="product" compact class="mt-auto pt-2" />
    </article>
</template>
