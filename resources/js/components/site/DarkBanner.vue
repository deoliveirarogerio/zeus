<script setup lang="ts">
import SmartLink from '@/components/site/SmartLink.vue';
import { darkBannerPhotos, type ContentImage } from '@/lib/media';
import { computed } from 'vue';

const props = defineProps<{
    eyebrow?: string | null;
    title: string;
    text?: string | null;
    button_label?: string | null;
    button_url?: string | null;
    background?: ContentImage | null;
    thumbs?: (ContentImage | null)[];
}>();

// Cada imagem sem cadastro no painel usa a foto padrão daquela posição.
const background = computed(() => (props.background ? { ...props.background, width: 1920, height: 860 } : darkBannerPhotos.background));
const thumbs = computed(() => darkBannerPhotos.thumbs.map((fallback, index) => props.thumbs?.[index] ?? fallback));
</script>

<template>
    <section class="relative overflow-hidden bg-night py-20 text-white">
        <img
            :src="background.src"
            :srcset="background.srcset"
            sizes="100vw"
            alt=""
            :width="background.width"
            :height="background.height"
            loading="lazy"
            class="absolute inset-0 h-full w-full object-cover"
        />
        <div class="absolute inset-0 bg-night/85 lg:bg-transparent lg:bg-gradient-to-l lg:from-night lg:via-night/90 lg:to-night/40" />
        <div class="site-container relative">
            <div class="max-w-xl lg:ml-auto lg:mr-24">
                <p v-if="eyebrow" class="text-sm font-bold tracking-widest text-white/70">{{ eyebrow }}</p>
                <h2 class="mt-2 text-3xl font-black uppercase leading-tight sm:text-4xl">{{ title }}</h2>
                <p v-if="text" class="mt-4 text-base leading-7 text-white/80">{{ text }}</p>
                <div class="mt-6 flex gap-3">
                    <img
                        v-for="(thumb, index) in thumbs"
                        :key="thumb.src"
                        :src="thumb.src"
                        :srcset="thumb.srcset"
                        :sizes="index === 0 ? '160px' : '96px'"
                        :alt="thumb.alt"
                        loading="lazy"
                        :width="index === 0 ? 160 : 96"
                        height="96"
                        :class="['h-24 object-cover', index === 0 ? 'w-40' : 'w-24']"
                    />
                </div>
                <SmartLink v-if="button_url && button_label" :href="button_url" class="btn mt-8">{{ button_label }}</SmartLink>
            </div>
        </div>
    </section>
</template>
