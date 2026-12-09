<script setup lang="ts">
import CategoryTabs from '@/components/site/CategoryTabs.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import SitePagination from '@/components/site/SitePagination.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { Paginated } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    categories: { slug: string; name: string }[];
    products: Paginated<ProductCardData>;
    q: string;
    activeCategory: string | null;
}>();

const search = ref(props.q);
const submit = () => {
    const query: Record<string, string> = {};
    if (search.value) query.q = search.value;
    if (props.activeCategory) query.categoria = props.activeCategory;
    router.get('/produtos', query, { preserveScroll: true });
};
</script>

<template>
    <Head title="Produtos">
        <meta
            name="description"
            content="Quadro de comando Zeus VVVF, indicadores de posição IPDS, setas e anunciador de voz para elevadores. Solicite orçamento."
        />
        <meta v-if="q || products.current_page > 1" name="robots" content="noindex, follow" />
    </Head>

    <SiteLayout
        title="Produtos"
        description="Comandos, indicadores e acessórios para elevadores. Solicite seu orçamento."
        :breadcrumbs="[{ label: 'Produtos' }]"
    >
        <div class="site-container flex flex-col gap-4 pt-12 lg:flex-row lg:items-center lg:justify-between">
            <CategoryTabs :categories="categories" :active="activeCategory" />
            <form role="search" class="flex w-full max-w-md" @submit.prevent="submit">
                <label for="busca-produtos" class="sr-only">Buscar produtos</label>
                <input
                    id="busca-produtos"
                    v-model="search"
                    type="search"
                    placeholder="Buscar por nome ou código"
                    class="w-full border border-slate-300 px-4 py-2.5 text-base focus:border-brand"
                />
                <button type="submit" class="grid w-12 place-items-center bg-brand-dark text-white" aria-label="Buscar">
                    <Search class="size-5" :stroke-width="1.75" />
                </button>
            </form>
        </div>

        <template v-if="products.data.length">
            <ProductGrid :products="products.data" />
            <SitePagination :links="products.links" :last-page="products.last_page" />
        </template>
        <p v-else-if="q" class="site-container py-16 text-center text-base text-mute">Nenhum produto encontrado para "{{ q }}".</p>
        <p v-else class="site-container py-16 text-center text-base text-mute">Nenhum produto cadastrado nesta categoria.</p>
    </SiteLayout>
</template>
