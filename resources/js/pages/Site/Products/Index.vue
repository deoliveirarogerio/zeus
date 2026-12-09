<script setup lang="ts">
import CategoryTabs from '@/components/site/CategoryTabs.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    categories: { slug: string; name: string }[];
    products: ProductCardData[];
    q: string;
}>();

const search = ref(props.q);
const submit = () => router.get('/produtos', search.value ? { q: search.value } : {}, { preserveScroll: true });
</script>

<template>
    <Head title="Produtos">
        <meta
            name="description"
            content="Quadro de comando Zeus VVVF, indicadores de posição IPDS, setas e anunciador de voz para elevadores. Solicite orçamento."
        />
    </Head>

    <SiteLayout
        title="Produtos"
        description="Comandos, indicadores e acessórios para elevadores. Solicite seu orçamento."
        :breadcrumbs="[{ label: 'Produtos' }]"
    >
        <div class="site-container flex flex-col gap-4 pt-12 lg:flex-row lg:items-center lg:justify-between">
            <CategoryTabs :categories="categories" />
            <form role="search" class="flex w-full max-w-md" @submit.prevent="submit">
                <label for="busca-produtos" class="sr-only">Buscar produtos</label>
                <input
                    id="busca-produtos"
                    v-model="search"
                    type="search"
                    placeholder="Buscar por nome ou modelo"
                    class="w-full border border-slate-300 px-4 py-2.5 text-base focus:border-brand"
                />
                <button type="submit" class="grid w-12 place-items-center bg-brand-dark text-white" aria-label="Buscar">
                    <Search class="size-5" :stroke-width="1.75" />
                </button>
            </form>
        </div>

        <ProductGrid v-if="products.length" :products="products" />
        <p v-else class="site-container py-16 text-center text-base text-mute">Nenhum produto encontrado para "{{ q }}".</p>
    </SiteLayout>
</template>
