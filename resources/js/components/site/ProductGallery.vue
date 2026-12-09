<script setup lang="ts">
import { computed, ref } from 'vue';

export interface GalleryImage {
    id: number;
    url: string;
    thumb: string;
    srcset: string;
    alt: string;
}

const props = defineProps<{ images: GalleryImage[]; fallback: string; name: string }>();

const current = ref(0);
const active = computed(() => props.images[current.value] ?? null);

// Zoom: no desktop, a imagem amplia 2x seguindo o ponteiro; no toque, o link abre a foto inteira.
const zoomed = ref(false);
const origin = ref('50% 50%');

const onMove = (event: PointerEvent) => {
    if (event.pointerType !== 'mouse') return;
    const box = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const x = ((event.clientX - box.left) / box.width) * 100;
    const y = ((event.clientY - box.top) / box.height) * 100;
    origin.value = `${x.toFixed(1)}% ${y.toFixed(1)}%`;
    zoomed.value = true;
};
</script>

<template>
    <div>
        <a
            v-if="active"
            :href="active.url"
            target="_blank"
            rel="noopener"
            class="block overflow-hidden border border-slate-200 bg-white p-6"
            :aria-label="`Abrir a foto ampliada: ${active.alt}`"
            @pointermove="onMove"
            @pointerleave="zoomed = false"
        >
            <img
                :src="active.url"
                :srcset="active.srcset"
                sizes="(min-width: 1024px) 600px, 100vw"
                :alt="active.alt"
                width="1200"
                height="1200"
                fetchpriority="high"
                class="mx-auto aspect-square w-full max-w-md object-contain transition-transform duration-200"
                :style="{ transformOrigin: origin, transform: zoomed ? 'scale(2)' : 'scale(1)' }"
            />
        </a>
        <div v-else class="border border-slate-200 p-6">
            <img :src="fallback" :alt="name" width="600" height="600" class="mx-auto aspect-square w-full max-w-md object-contain" />
        </div>

        <ul v-if="images.length > 1" class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5" aria-label="Fotos do produto">
            <li v-for="(image, index) in images" :key="image.id">
                <button
                    type="button"
                    :class="['block w-full border-2 bg-white p-1', index === current ? 'border-brand-dark' : 'border-slate-200 hover:border-brand']"
                    :aria-pressed="index === current"
                    :aria-label="`Ver foto ${index + 1}: ${image.alt}`"
                    @click="current = index"
                >
                    <img :src="image.thumb" alt="" width="400" height="400" loading="lazy" class="aspect-square w-full object-contain" />
                </button>
            </li>
        </ul>
    </div>
</template>
