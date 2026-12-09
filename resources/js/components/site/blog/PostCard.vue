<script setup lang="ts">
import { formatDate } from '@/lib/date';
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

export interface PostCardData {
    id: number;
    title: string;
    excerpt: string | null;
    url: string;
    image: string;
    srcset: string | null;
    image_alt: string;
    date: string | null;
    reading_time: number;
    category: { slug: string; name: string } | null;
}

defineProps<{ post: PostCardData; headingLevel?: 'h2' | 'h3' }>();
</script>

<template>
    <article class="group flex flex-col bg-white shadow-card">
        <Link :href="post.url" class="block overflow-hidden" tabindex="-1" aria-hidden="true">
            <img
                :src="post.image"
                :srcset="post.srcset ?? undefined"
                sizes="(min-width: 1024px) 24rem, (min-width: 640px) 50vw, 100vw"
                :alt="post.image_alt"
                width="800"
                height="450"
                loading="lazy"
                class="aspect-video w-full object-cover transition duration-500 group-hover:scale-105"
            />
        </Link>
        <div class="flex flex-1 flex-col p-5">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                <time v-if="post.date" :datetime="post.date" class="bg-brand-dark px-2 py-0.5 font-bold text-white">{{ formatDate(post.date) }}</time>
                <Link v-if="post.category" :href="`/blog/categoria/${post.category.slug}`" class="font-bold text-brand-dark hover:underline">
                    {{ post.category.name }}
                </Link>
            </p>
            <component :is="headingLevel ?? 'h3'" class="mt-3 text-lg font-bold leading-snug">
                <Link :href="post.url" class="hover:text-brand-dark">{{ post.title }}</Link>
            </component>
            <p v-if="post.excerpt" class="mt-2 text-base leading-7 text-mute">{{ post.excerpt }}</p>
            <p class="mt-auto flex items-center justify-between pt-4 text-sm">
                <span class="text-mute">{{ post.reading_time }} min de leitura</span>
                <Link :href="post.url" class="inline-flex items-center gap-1 font-bold text-brand-dark hover:underline">
                    Ler artigo<span class="sr-only">: {{ post.title }}</span>
                    <ArrowRight class="size-4" aria-hidden="true" />
                </Link>
            </p>
        </div>
    </article>
</template>
