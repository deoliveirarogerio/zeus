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
import { Head } from '@inertiajs/vue3';

defineProps<{
    slides: Slide[];
    features: { eyebrow: string; title: string; items: { icon: string; title: string; text: string }[] };
    about: { title: string; summary: string[]; years: number; counter: { value: string; label: string } };
    products: ProductCardData[];
    darkBanner: { eyebrow?: string; title: string; text: string; button_label?: string; button_url?: string };
    posts: PostCardData[];
}>();
</script>

<template>
    <Head title="Comandos, indicadores e conserto de placas para elevadores">
        <meta
            name="description"
            content="Comando eletrônico Zeus VVVF, indicadores de posição e conserto de placas eletrônicas para elevadores. Desde 1995. Solicite seu orçamento."
        />
    </Head>

    <SiteLayout>
        <template #hero>
            <h1 class="sr-only">Zeus Comandos: comandos eletrônicos, indicadores e conserto de placas para elevadores</h1>
            <HeroSlider :slides="slides" />
        </template>

        <FeatureCards v-bind="features" />
        <AboutSection v-bind="about" />
        <CtaBar />
        <ProductGrid :products="products" eyebrow="Linha Zeus" title="Nossos produtos" />
        <DarkBanner v-bind="darkBanner" />
        <LatestPosts :posts="posts" />
    </SiteLayout>
</template>
