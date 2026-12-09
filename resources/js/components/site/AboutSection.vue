<script setup lang="ts">
import SmartLink from '@/components/site/SmartLink.vue';
import { companyPhoto, type ContentImage } from '@/lib/media';
import { computed } from 'vue';

const props = defineProps<{
    title: string;
    paragraphs: string[];
    years: number;
    counter_value?: string | null;
    counter_label?: string | null;
    button_label?: string | null;
    button_url?: string | null;
    image?: ContentImage | null;
    /** Espaço extra no topo para os cards da faixa azul que ficam sobrepostos. */
    overlap?: boolean;
}>();

// Sem imagem no painel, usa a foto padrão da empresa.
const photo = computed(() => (props.image ? { ...props.image, width: 1536, height: 1024 } : companyPhoto));
</script>

<template>
    <section :class="['site-container grid items-center gap-10 pb-16 lg:grid-cols-2', overlap ? 'pt-40' : 'pt-16']">
        <div class="relative">
            <div class="absolute -left-2 -top-4 z-10 grid size-28 place-items-center bg-brand text-center text-white sm:-left-4">
                <span>
                    <span class="block text-3xl font-black">{{ years }}+</span>
                    <span class="text-sm leading-tight">Anos de experiência</span>
                </span>
            </div>
            <img
                :src="photo.src"
                :srcset="photo.srcset"
                sizes="(min-width: 1024px) 40rem, 100vw"
                :alt="photo.alt"
                :width="photo.width"
                :height="photo.height"
                loading="lazy"
                class="aspect-[3/2] w-full object-cover"
            />
        </div>
        <div>
            <h2 class="text-3xl font-black">{{ title }}</h2>
            <p v-for="(paragraph, index) in paragraphs" :key="index" :class="['text-base leading-7 text-mute', index === 0 ? 'mt-5' : 'mt-4']">
                {{ paragraph }}
            </p>
            <p v-if="counter_value" class="mt-6 flex items-baseline gap-3">
                <span class="text-2xl font-bold text-brand">{{ counter_value }}</span>
                <span class="text-sm font-bold">{{ counter_label }}</span>
            </p>
            <SmartLink v-if="button_label && button_url" :href="button_url" class="btn mt-6">{{ button_label }}</SmartLink>
        </div>
    </section>
</template>
