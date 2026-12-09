<script setup lang="ts">
import CategoryTabs from '@/components/site/CategoryTabs.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import SitePagination from '@/components/site/SitePagination.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { Paginated } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    category: {
        slug: string;
        name: string;
        description: string | null;
        seo_title: string | null;
        seo_description: string | null;
        parent: { slug: string; name: string } | null;
    };
    rootSlug: string;
    categories: { slug: string; name: string }[];
    subcategories: { slug: string; name: string }[];
    products: Paginated<ProductCardData>;
}>();

const breadcrumbs = computed(() => [
    { label: 'Produtos', href: '/produtos' },
    ...(props.category.parent ? [{ label: props.category.parent.name, href: `/produtos/${props.category.parent.slug}` }] : []),
    { label: props.category.name },
]);
</script>

<template>
    <Head :title="category.seo_title || category.name">
        <meta name="description" :content="category.seo_description || category.description || `${category.name}: produtos para elevadores.`" />
        <meta v-if="products.current_page > 1" name="robots" content="noindex, follow" />
    </Head>

    <SiteLayout :title="category.name" :description="category.description ?? undefined" :breadcrumbs="breadcrumbs">
        <div class="site-container grid gap-4 pt-12">
            <CategoryTabs :categories="categories" :active="rootSlug" />
            <nav v-if="subcategories.length" aria-label="Subcategorias" class="flex flex-wrap gap-2">
                <Link
                    :href="`/produtos/${rootSlug}`"
                    :class="[
                        'px-3 py-1.5 text-sm font-bold',
                        category.slug === rootSlug ? 'bg-brand-soft text-brand-dark' : 'text-mute hover:text-brand-dark',
                    ]"
                    :aria-current="category.slug === rootSlug ? 'page' : undefined"
                >
                    Todas
                </Link>
                <Link
                    v-for="sub in subcategories"
                    :key="sub.slug"
                    :href="`/produtos/${sub.slug}`"
                    :class="[
                        'px-3 py-1.5 text-sm font-bold',
                        category.slug === sub.slug ? 'bg-brand-soft text-brand-dark' : 'text-mute hover:text-brand-dark',
                    ]"
                    :aria-current="category.slug === sub.slug ? 'page' : undefined"
                >
                    {{ sub.name }}
                </Link>
            </nav>
        </div>

        <template v-if="products.data.length">
            <ProductGrid :products="products.data" />
            <SitePagination :links="products.links" :last-page="products.last_page" />
        </template>
        <p v-else class="site-container py-16 text-center text-base text-mute">Nenhum produto nesta categoria por enquanto.</p>
    </SiteLayout>
</template>
