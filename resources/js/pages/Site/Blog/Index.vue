<script setup lang="ts">
import PostCard, { type PostCardData } from '@/components/site/blog/PostCard.vue';
import SitePagination from '@/components/site/SitePagination.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Rss, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    categories: { slug: string; name: string }[];
    posts: Paginated<PostCardData>;
    q: string;
    category: { slug: string; name: string; description: string | null; seo_title: string | null; seo_description: string | null } | null;
    tag: { slug: string; name: string } | null;
}>();

const heading = computed(() => props.category?.name ?? (props.tag ? `Tag: ${props.tag.name}` : 'Blog'));
const description = computed(
    () =>
        props.category?.seo_description ||
        props.category?.description ||
        'Notícias e curiosidades sobre comandos eletrônicos, placas e modernização de elevadores.',
);

const breadcrumbs = computed(() =>
    props.category || props.tag ? [{ label: 'Blog', href: '/blog' }, { label: heading.value }] : [{ label: 'Blog' }],
);

// Busca, tags e páginas seguintes ficam fora dos buscadores (conteúdo repetido).
const noindex = computed(() => Boolean(props.q || props.tag || props.posts.current_page > 1));

const search = ref(props.q);
const submit = () => router.get('/blog', search.value ? { q: search.value } : {}, { preserveScroll: true });

const tab = (active: boolean) =>
    [
        'border px-4 py-2 text-sm font-bold',
        active ? 'border-brand-dark bg-brand-dark text-white' : 'border-slate-200 hover:border-brand hover:text-brand-dark',
    ].join(' ');
</script>

<template>
    <Head :title="category?.seo_title || heading">
        <meta name="description" :content="description" />
        <meta v-if="noindex" name="robots" content="noindex, follow" />
        <link rel="alternate" type="application/rss+xml" title="Blog Zeus Comandos" href="/blog/feed.xml" />
    </Head>

    <SiteLayout :title="heading" :description="category?.description ?? undefined" :breadcrumbs="breadcrumbs">
        <div class="site-container flex flex-col gap-4 pt-12 lg:flex-row lg:items-center lg:justify-between">
            <nav aria-label="Categorias do blog" class="flex flex-wrap gap-2">
                <Link href="/blog" :class="tab(!category)" :aria-current="!category && !tag ? 'page' : undefined">Todos</Link>
                <Link
                    v-for="item in categories"
                    :key="item.slug"
                    :href="`/blog/categoria/${item.slug}`"
                    :class="tab(category?.slug === item.slug)"
                    :aria-current="category?.slug === item.slug ? 'page' : undefined"
                >
                    {{ item.name }}
                </Link>
            </nav>
            <form role="search" class="flex w-full max-w-md" @submit.prevent="submit">
                <label for="busca-blog" class="sr-only">Buscar no blog</label>
                <input
                    id="busca-blog"
                    v-model="search"
                    type="search"
                    placeholder="Buscar artigos"
                    class="w-full border border-slate-300 px-4 py-2.5 text-base focus:border-brand"
                />
                <button type="submit" class="grid w-12 place-items-center bg-brand-dark text-white" aria-label="Buscar">
                    <Search class="size-5" :stroke-width="1.75" />
                </button>
            </form>
        </div>

        <section class="site-container py-10">
            <h2 class="sr-only">Artigos</h2>
            <div v-if="posts.data.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <PostCard v-for="post in posts.data" :key="post.id" :post="post" />
            </div>
            <p v-else-if="q" class="py-10 text-center text-base text-mute">Nenhum artigo encontrado para "{{ q }}".</p>
            <p v-else class="py-10 text-center text-base text-mute">Nenhum artigo publicado ainda.</p>

            <SitePagination v-if="posts.last_page > 1" :links="posts.links" :last-page="posts.last_page" />

            <p class="mt-10 text-center text-sm">
                <a href="/blog/feed.xml" class="inline-flex items-center gap-1 font-bold text-brand-dark hover:underline">
                    <Rss class="size-4" aria-hidden="true" />Assine o RSS do blog
                </a>
            </p>
        </section>
    </SiteLayout>
</template>
