<script setup lang="ts">
import { companyPhoto } from '@/lib/media';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title: string;
    summary: string[];
    years: number;
    counter: { value: string; label: string };
}>();
</script>

<template>
    <section class="site-container grid items-center gap-10 pb-16 pt-40 lg:grid-cols-2">
        <div class="relative">
            <div class="absolute -left-2 -top-4 z-10 grid size-28 place-items-center bg-brand text-center text-white sm:-left-4">
                <span>
                    <span class="block text-3xl font-black">{{ years }}+</span>
                    <span class="text-sm leading-tight">Anos de experiência</span>
                </span>
            </div>
            <img
                :src="companyPhoto.src"
                :srcset="companyPhoto.srcset"
                sizes="(min-width: 1024px) 40rem, 100vw"
                :alt="companyPhoto.alt"
                :width="companyPhoto.width"
                :height="companyPhoto.height"
                loading="lazy"
                class="aspect-[3/2] w-full object-cover"
            />
        </div>
        <div>
            <h2 class="text-3xl font-black">{{ title }}</h2>
            <p v-for="(paragraph, index) in summary" :key="index" :class="['text-base leading-7 text-mute', index === 0 ? 'mt-5' : 'mt-4']">
                {{ paragraph }}
            </p>
            <p class="mt-6 flex items-baseline gap-3">
                <span class="text-2xl font-bold text-brand">{{ counter.value }}</span>
                <span class="text-sm font-bold">{{ counter.label }}</span>
            </p>
            <Link href="/a-empresa" class="btn mt-6">Ver mais</Link>
        </div>
    </section>
</template>
