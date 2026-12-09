<script setup lang="ts">
import NativeFilter from '@/components/site/NativeFilter.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { formatBytes } from '@/lib/format';
import type { Option } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Download, FileText } from 'lucide-vue-next';
import { reactive, watch } from 'vue';

const props = defineProps<{
    downloads: {
        id: number;
        title: string;
        description: string | null;
        type: string;
        url: string | null;
        size: number | null;
        extension: string | null;
    }[];
    filters: { tipo: string; produto: string };
    types: Option[];
    products: Option[];
}>();

const filters = reactive({ ...props.filters });

watch(filters, () => {
    const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
    router.get('/downloads', query, { preserveState: true, preserveScroll: true, replace: true });
});
</script>

<template>
    <Head title="Downloads">
        <meta name="description" content="Relatórios, manuais e catálogos dos produtos Zeus Comandos." />
    </Head>

    <SiteLayout title="Downloads" description="Relatórios, manuais e catálogos." :breadcrumbs="[{ label: 'Downloads' }]">
        <section class="site-container py-16">
            <div v-if="types.length > 1 || products.length" class="mb-8 grid gap-3 sm:grid-cols-2 lg:max-w-2xl">
                <NativeFilter
                    v-if="types.length > 1"
                    id="filtro-tipo"
                    v-model="filters.tipo"
                    label="Tipo"
                    all-label="Todos os tipos"
                    :options="types"
                />
                <NativeFilter
                    v-if="products.length"
                    id="filtro-produto"
                    v-model="filters.produto"
                    label="Produto"
                    all-label="Todos os produtos"
                    :options="products"
                />
            </div>

            <ul v-if="downloads.length" class="grid gap-4">
                <li v-for="item in downloads" :key="item.id" class="flex flex-col gap-4 bg-white p-6 shadow-card sm:flex-row sm:items-center">
                    <FileText class="size-10 shrink-0 text-brand" :stroke-width="1.25" aria-hidden="true" />
                    <div class="flex-1">
                        <p class="text-sm font-bold text-brand-dark">{{ item.type }}</p>
                        <h2 class="text-lg font-bold">{{ item.title }}</h2>
                        <p v-if="item.description" class="mt-1 text-base text-mute">{{ item.description }}</p>
                    </div>
                    <a v-if="item.url" :href="item.url" class="btn shrink-0">
                        <Download class="size-5" aria-hidden="true" />Baixar
                        <span v-if="item.extension" class="font-normal"
                            >({{ item.extension }}<template v-if="item.size">, {{ formatBytes(item.size) }}</template
                            >)</span
                        >
                    </a>
                    <span v-else class="shrink-0 border border-slate-200 px-5 py-2.5 text-sm font-bold text-mute">Em breve</span>
                </li>
            </ul>
            <p v-else class="py-10 text-center text-base text-mute">Nenhum arquivo encontrado.</p>
        </section>
    </SiteLayout>
</template>
