<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Download, FileText } from 'lucide-vue-next';

defineProps<{
    downloads: { title: string; description: string; type: string; url: string | null }[];
}>();
</script>

<template>
    <Head title="Downloads">
        <meta name="description" content="Relatórios, manuais e catálogos dos produtos Zeus Comandos." />
    </Head>

    <SiteLayout title="Downloads" description="Relatórios, manuais e catálogos." :breadcrumbs="[{ label: 'Downloads' }]">
        <section class="site-container py-16">
            <ul class="grid gap-4">
                <li v-for="item in downloads" :key="item.title" class="flex flex-col gap-4 bg-white p-6 shadow-card sm:flex-row sm:items-center">
                    <FileText class="size-10 shrink-0 text-brand" :stroke-width="1.25" aria-hidden="true" />
                    <div class="flex-1">
                        <p class="text-sm font-bold text-brand-dark">{{ item.type }}</p>
                        <h2 class="text-lg font-bold">{{ item.title }}</h2>
                        <p class="mt-1 text-base text-mute">{{ item.description }}</p>
                    </div>
                    <a v-if="item.url" :href="item.url" class="btn shrink-0" download><Download class="size-5" aria-hidden="true" />Baixar</a>
                    <span v-else class="shrink-0 border border-slate-200 px-5 py-2.5 text-sm font-bold text-mute">Em breve</span>
                </li>
            </ul>
        </section>
    </SiteLayout>
</template>
