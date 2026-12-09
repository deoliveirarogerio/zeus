<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    eyebrow?: string;
    title: string;
    text: string;
    button_label?: string;
    button_url?: string;
    image: string;
    thumbs?: string[];
}>();
</script>

<template>
    <section class="relative overflow-hidden bg-night py-20 text-white">
        <img :src="image" alt="" width="1920" height="800" loading="lazy" class="absolute inset-0 h-full w-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-night via-night/90 to-night/65" />
        <div class="site-container relative">
            <div class="max-w-xl lg:ml-auto lg:mr-24">
                <p v-if="eyebrow" class="text-sm font-bold tracking-widest text-white/70">{{ eyebrow }}</p>
                <h2 class="mt-2 text-3xl font-black uppercase leading-tight sm:text-4xl">{{ title }}</h2>
                <p class="mt-4 text-base leading-7 text-white/80">{{ text }}</p>
                <div v-if="thumbs?.length" class="mt-6 flex gap-3">
                    <img
                        v-for="(thumb, index) in thumbs"
                        :key="thumb"
                        :src="thumb"
                        alt=""
                        loading="lazy"
                        :width="index === 0 ? 160 : 96"
                        height="96"
                        :class="['h-24 object-cover', index === 0 ? 'w-40' : 'w-24']"
                    />
                </div>
                <Link v-if="button_url && button_label" :href="button_url" class="btn mt-8">{{ button_label }}</Link>
            </div>
        </div>
    </section>
</template>
