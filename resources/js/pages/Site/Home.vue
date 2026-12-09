<script setup lang="ts">
import AboutSection from '@/components/site/AboutSection.vue';
import LatestPosts from '@/components/site/blog/LatestPosts.vue';
import type { PostCardData } from '@/components/site/blog/PostCard.vue';
import CtaBar from '@/components/site/CtaBar.vue';
import DarkBanner from '@/components/site/DarkBanner.vue';
import FeatureCards from '@/components/site/FeatureCards.vue';
import HeroSlider, { type Slide } from '@/components/site/HeroSlider.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { ContentImage } from '@/lib/media';
import type { SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Section {
    enabled: boolean;
}

/** Conteúdo editável no painel (Página inicial). */
interface HomeContent {
    seo: { title: string; description: string | null };
    features: Section & { eyebrow: string | null; title: string; items: { icon: string; title: string; text: string }[] };
    about: Section & {
        title: string;
        paragraphs: string[];
        years: number;
        counter_value: string | null;
        counter_label: string | null;
        button_label: string | null;
        button_url: string | null;
        image: ContentImage | null;
    };
    cta: Section & { text: string; button_label: string; button_url: string };
    products: Section & { eyebrow: string | null; title: string };
    banner: Section & {
        eyebrow: string | null;
        title: string;
        text: string | null;
        button_label: string | null;
        button_url: string | null;
        background: ContentImage | null;
        thumbs: (ContentImage | null)[];
    };
    blog: Section & { eyebrow: string | null; title: string };
}

const props = defineProps<{
    content: HomeContent;
    slides: Slide[];
    products: ProductCardData[];
    posts: PostCardData[];
}>();

const page = usePage<SharedData>();
const absoluteUrl = computed(() => `${page.props.ziggy.url}/`);
const features = computed(() => ({
    eyebrow: props.content.features.eyebrow,
    title: props.content.features.title,
    items: props.content.features.items,
}));
const about = computed(() => {
    const { enabled, ...rest } = props.content.about;
    return { ...rest, overlap: props.content.features.enabled && enabled };
});
const banner = computed(() => {
    const { enabled, ...rest } = props.content.banner;
    return enabled ? rest : null;
});
</script>

<template>
    <Head :title="content.seo.title">
        <meta v-if="content.seo.description" name="description" :content="content.seo.description" />
        <link rel="canonical" :href="absoluteUrl" />
        <meta property="og:type" content="website" />
        <meta property="og:title" :content="content.seo.title" />
        <meta v-if="content.seo.description" property="og:description" :content="content.seo.description" />
        <meta property="og:url" :content="absoluteUrl" />
    </Head>

    <SiteLayout>
        <template #hero>
            <h1 class="sr-only">{{ page.props.site.company.name }}: {{ content.seo.title }}</h1>
            <HeroSlider :slides="slides" />
        </template>

        <FeatureCards v-if="content.features.enabled" v-bind="features" />
        <AboutSection v-if="content.about.enabled" v-bind="about" />
        <CtaBar v-if="content.cta.enabled" :text="content.cta.text" :label="content.cta.button_label" :href="content.cta.button_url" />
        <ProductGrid
            v-if="content.products.enabled && products.length"
            :products="products"
            :eyebrow="content.products.eyebrow ?? undefined"
            :title="content.products.title"
        />
        <DarkBanner v-if="banner" v-bind="banner" />
        <LatestPosts v-if="content.blog.enabled" :posts="posts" :eyebrow="content.blog.eyebrow" :title="content.blog.title" />
    </SiteLayout>
</template>
