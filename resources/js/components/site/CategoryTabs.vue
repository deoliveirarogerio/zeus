<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ categories: { slug: string; name: string }[]; active?: string | null }>();
</script>

<template>
    <nav aria-label="Categorias de produtos" class="flex flex-wrap gap-2">
        <Link
            href="/produtos"
            :class="[
                'border px-4 py-2 text-sm font-bold',
                !active ? 'border-brand-dark bg-brand-dark text-white' : 'border-slate-200 hover:border-brand hover:text-brand-dark',
            ]"
            :aria-current="!active ? 'page' : undefined"
        >
            Todos
        </Link>
        <Link
            v-for="category in categories"
            :key="category.slug"
            :href="`/produtos/${category.slug}`"
            :class="[
                'border px-4 py-2 text-sm font-bold',
                active === category.slug ? 'border-brand-dark bg-brand-dark text-white' : 'border-slate-200 hover:border-brand hover:text-brand-dark',
            ]"
            :aria-current="active === category.slug ? 'page' : undefined"
        >
            {{ category.name }}
        </Link>
    </nav>
</template>
