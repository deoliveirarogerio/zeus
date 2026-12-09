<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ active: 'posts' | 'categories' | 'tags' }>();

const tabs = [
    { key: 'posts', label: 'Artigos', route: 'admin.posts.index' },
    { key: 'categories', label: 'Categorias', route: 'admin.post-categories.index' },
    { key: 'tags', label: 'Tags', route: 'admin.tags.index' },
] as const;
</script>

<template>
    <nav class="mb-6 flex gap-1 border-b" aria-label="Seções do blog">
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="route(tab.route)"
            :aria-current="active === tab.key ? 'page' : undefined"
            :class="[
                '-mb-px border-b-2 px-4 py-2 text-sm font-bold',
                active === tab.key ? 'border-primary text-primary' : 'border-transparent text-mute hover:text-ink',
            ]"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
