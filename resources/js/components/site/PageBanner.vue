<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

/**
 * Faixa escura do topo das páginas internas (a home usa o HeroSlider).
 * O menu em pílula fica sobreposto à borda superior.
 */
defineProps<{
    title: string;
    description?: string;
    breadcrumbs?: { label: string; href?: string }[];
}>();
</script>

<template>
    <div class="bg-night bg-gradient-to-r from-night to-brand-dark/80 pb-12 pt-16 text-white lg:pb-14 lg:pt-20">
        <div class="site-container">
            <nav v-if="breadcrumbs?.length" aria-label="Você está em" class="mb-3 text-sm text-white/75">
                <ol class="flex flex-wrap items-center gap-1">
                    <li><Link href="/" class="hover:text-white">Home</Link></li>
                    <li v-for="(crumb, index) in breadcrumbs" :key="index" class="flex items-center gap-1">
                        <ChevronRight class="size-3" aria-hidden="true" />
                        <Link v-if="crumb.href" :href="crumb.href" class="hover:text-white">{{ crumb.label }}</Link>
                        <span v-else aria-current="page">{{ crumb.label }}</span>
                    </li>
                </ol>
            </nav>
            <h1 class="text-3xl font-black leading-tight sm:text-4xl">{{ title }}</h1>
            <p v-if="description" class="mt-3 max-w-2xl text-white/80">{{ description }}</p>
        </div>
    </div>
</template>
