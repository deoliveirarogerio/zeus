<script setup lang="ts">
import type { PaginationLink } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{ links: PaginationLink[]; lastPage: number }>();

// Laravel envia rótulos com entidades HTML (&laquo; / &raquo;) e o texto em inglês/pt.
const label = (text: string) =>
    text
        .replace(/&laquo;\s*/, '‹ ')
        .replace(/\s*&raquo;/, ' ›')
        .trim();
</script>

<template>
    <nav v-if="lastPage > 1" class="site-container flex flex-wrap justify-center gap-2 pb-16" aria-label="Paginação">
        <template v-for="(link, index) in links" :key="index">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                :aria-current="link.active ? 'page' : undefined"
                :class="[
                    'grid min-h-11 min-w-11 place-items-center border px-4 text-base font-bold',
                    link.active ? 'border-brand-dark bg-brand-dark text-white' : 'border-slate-200 hover:border-brand hover:text-brand-dark',
                ]"
            >
                {{ label(link.label) }}
            </Link>
            <span v-else class="grid min-h-11 min-w-11 place-items-center border border-slate-100 px-4 text-base text-mute/60">{{
                label(link.label)
            }}</span>
        </template>
    </nav>
</template>
