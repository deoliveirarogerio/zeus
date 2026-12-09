<script setup lang="ts">
import PostCard, { type PostCardData } from '@/components/site/blog/PostCard.vue';
import ShareButtons from '@/components/site/blog/ShareButtons.vue';
import CtaBar from '@/components/site/CtaBar.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { formatDate } from '@/lib/date';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, Clock, Tag, UserRound } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    post: PostCardData & {
        content: string | null;
        share_image: string;
        seo_title: string | null;
        seo_description: string | null;
        published_at: string | null;
        updated_at: string | null;
        author: string;
        tags: { slug: string; name: string }[];
    };
    related: PostCardData[];
    jsonLd: Record<string, unknown>;
}>();

const page = usePage<SharedData>();
const absoluteUrl = computed(() => `${page.props.ziggy.url}${props.post.url}`);
const title = computed(() => props.post.seo_title || props.post.title);
const description = computed(() => props.post.seo_description || props.post.excerpt || props.post.title);

// "<" escapado para o JSON não fechar a tag <script>. O <Head> do Inertia grava o texto sem escapar.
const jsonLdText = computed(() => JSON.stringify(props.jsonLd).replace(/</g, '\\u003c'));

const breadcrumbs = computed(() => [
    { label: 'Blog', href: '/blog' },
    ...(props.post.category ? [{ label: props.post.category.name, href: `/blog/categoria/${props.post.category.slug}` }] : []),
    { label: props.post.title },
]);
</script>

<template>
    <Head :title="title">
        <meta name="description" :content="description" />
        <link rel="canonical" :href="absoluteUrl" />
        <meta property="og:type" content="article" />
        <meta property="og:title" :content="title" />
        <meta property="og:description" :content="description" />
        <meta property="og:url" :content="absoluteUrl" />
        <meta property="og:site_name" :content="page.props.site.company.name" />
        <meta property="og:locale" content="pt_BR" />
        <meta property="og:image" :content="post.share_image" />
        <meta property="og:image:secure_url" :content="post.share_image" />
        <meta property="og:image:type" content="image/jpeg" />
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="630" />
        <meta property="og:image:alt" :content="post.image_alt || post.title" />
        <meta v-if="post.category" property="article:section" :content="post.category.name" />
        <meta v-for="tag in post.tags" :key="tag.slug" property="article:tag" :content="tag.name" />
        <meta v-if="post.published_at" property="article:published_time" :content="post.published_at" />
        <meta v-if="post.updated_at" property="article:modified_time" :content="post.updated_at" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="title" />
        <meta name="twitter:description" :content="description" />
        <meta name="twitter:image" :content="post.share_image" />
        <meta name="twitter:image:alt" :content="post.image_alt || post.title" />
        <component :is="'script'" type="application/ld+json" head-key="json-ld">{{ jsonLdText }}</component>
    </Head>

    <SiteLayout :title="post.title" :breadcrumbs="breadcrumbs">
        <article class="site-container py-12">
            <div class="mx-auto max-w-3xl">
                <p class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-mute">
                    <Link
                        v-if="post.category"
                        :href="`/blog/categoria/${post.category.slug}`"
                        class="bg-brand-dark px-2 py-0.5 font-bold text-white hover:bg-ink"
                    >
                        {{ post.category.name }}
                    </Link>
                    <span v-if="post.published_at" class="inline-flex items-center gap-1.5">
                        <CalendarDays class="size-4" aria-hidden="true" />
                        <time :datetime="post.published_at">{{ formatDate(post.published_at) }}</time>
                    </span>
                    <span class="inline-flex items-center gap-1.5"><UserRound class="size-4" aria-hidden="true" />{{ post.author }}</span>
                    <span class="inline-flex items-center gap-1.5"
                        ><Clock class="size-4" aria-hidden="true" />{{ post.reading_time }} min de leitura</span
                    >
                </p>

                <p v-if="post.excerpt" class="mt-6 text-xl leading-8 text-ink">{{ post.excerpt }}</p>

                <img
                    :src="post.image"
                    :srcset="post.srcset ?? undefined"
                    sizes="(min-width: 768px) 48rem, 100vw"
                    :alt="post.image_alt"
                    width="1200"
                    height="675"
                    fetchpriority="high"
                    class="mt-8 aspect-video w-full object-cover"
                />

                <div v-if="post.content" class="rich-text mt-8 text-lg leading-8" v-html="post.content" />

                <div v-if="post.tags.length" class="mt-10 flex flex-wrap items-center gap-2">
                    <Tag class="size-4 text-mute" aria-hidden="true" />
                    <span class="sr-only">Tags:</span>
                    <Link
                        v-for="tag in post.tags"
                        :key="tag.slug"
                        :href="`/blog/tag/${tag.slug}`"
                        class="border border-slate-200 px-3 py-1 text-sm hover:border-brand-dark hover:text-brand-dark"
                    >
                        {{ tag.name }}
                    </Link>
                </div>

                <div class="mt-8 border-t border-slate-200 pt-6">
                    <ShareButtons :url="absoluteUrl" :title="post.title" />
                </div>
            </div>
        </article>

        <CtaBar text="Precisa de um comando, indicador ou conserto de placa?" />

        <section v-if="related.length" class="site-container py-16">
            <h2 class="title text-center">Leia também</h2>
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <PostCard v-for="item in related" :key="item.id" :post="item" />
            </div>
        </section>
    </SiteLayout>
</template>
