<script setup lang="ts">
import SiteIcon from '@/components/site/SiteIcon.vue';

defineProps<{
    eyebrow?: string | null;
    title: string;
    items: { icon: string; title: string; text: string }[];
}>();
</script>

<template>
    <section class="bg-brand pt-16 text-center text-white">
        <p v-if="eyebrow" class="text-sm font-bold">{{ eyebrow }}</p>
        <h2 class="mt-1 text-3xl font-bold">{{ title }}</h2>
        <div class="site-container mt-10 grid translate-y-16 gap-5 text-ink sm:grid-cols-2 lg:grid-cols-4">
            <article v-for="item in items" :key="item.title" class="bg-white px-6 py-8 shadow-card">
                <h3 class="text-lg font-bold">{{ item.title }}</h3>
                <SiteIcon :name="item.icon" class="mx-auto mt-4 size-12 text-brand" />
                <p class="mt-4 text-base leading-relaxed text-mute">{{ item.text }}</p>
            </article>
        </div>
    </section>
</template>
