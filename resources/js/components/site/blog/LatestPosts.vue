<script setup lang="ts">
import PostCard, { type PostCardData } from '@/components/site/blog/PostCard.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ posts: PostCardData[] }>();
</script>

<template>
    <section v-if="posts.length" class="site-container py-16">
        <p class="eyebrow text-center">Novidades do nosso blog</p>
        <h2 class="title mt-1 text-center">Blog</h2>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <PostCard v-for="post in posts" :key="post.id" :post="post" />
        </div>
        <p class="mt-10 text-center">
            <Link href="/blog" class="btn">Ver todos os artigos</Link>
        </p>
    </section>
</template>
