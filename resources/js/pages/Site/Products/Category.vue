<script setup lang="ts">
import CategoryTabs from '@/components/site/CategoryTabs.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    category: { slug: string; name: string; description: string };
    categories: { slug: string; name: string }[];
    products: ProductCardData[];
}>();
</script>

<template>
    <Head :title="category.name">
        <meta name="description" :content="category.description" />
    </Head>

    <SiteLayout
        :title="category.name"
        :description="category.description"
        :breadcrumbs="[{ label: 'Produtos', href: '/produtos' }, { label: category.name }]"
    >
        <div class="site-container pt-12">
            <CategoryTabs :categories="categories" :active="category.slug" />
        </div>
        <ProductGrid :products="products" />
    </SiteLayout>
</template>
