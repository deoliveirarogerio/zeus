<script setup lang="ts">
import type { PaginationLink } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}>();

// Laravel envia rótulos com entidades HTML (&laquo; / &raquo;).
const label = (text: string) => text.replace('&laquo;', '‹').replace('&raquo;', '›');
</script>

<template>
    <nav v-if="total > 0" class="mt-4 flex flex-col items-center justify-between gap-3 text-sm sm:flex-row" aria-label="Paginação">
        <p class="text-mute">Exibindo {{ from }} a {{ to }} de {{ total }}</p>
        <div v-if="links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    :class="[
                        'min-w-9 border px-3 py-1.5 text-center',
                        link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-white hover:bg-accent',
                    ]"
                >
                    {{ label(link.label) }}
                </Link>
                <span v-else class="min-w-9 border border-border px-3 py-1.5 text-center text-mute/60">{{ label(link.label) }}</span>
            </template>
        </div>
    </nav>
</template>
