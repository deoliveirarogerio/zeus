<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Carrossel do topo da home (seção 6): 100% da largura, fade de 1s, zoom suave (Ken Burns) de 8s,
 * autoplay a cada 6,5s com pausa no mouse/foco, setas, indicadores, teclado e prefers-reduced-motion.
 */
export interface Slide {
    id?: string;
    eyebrow?: string | null;
    title: string;
    subtitle?: string | null;
    button_label?: string | null;
    button_url?: string | null;
    image: string;
    /** srcset da imagem principal (768/1280/1920 px). */
    srcset?: string | null;
    /** srcset da versão para celular (até 767 px). */
    image_mobile?: string | null;
}

// Links do próprio site navegam pelo Inertia; endereços completos abrem como link comum.
const isExternal = (url: string) => /^https?:\/\//i.test(url);

const props = defineProps<{ slides: Slide[] }>();

const AUTOPLAY_MS = 6500;
const FADE_MS = 1000;

const current = ref(0);
const leaving = ref<number | null>(null);
const paused = ref(false);
const reducedMotion = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;
let leavingTimer: ReturnType<typeof setTimeout> | undefined;

const autoplaying = computed(() => !reducedMotion.value && !paused.value && props.slides.length > 1);

const go = (index: number) => {
    const total = props.slides.length;
    const next = (index + total) % total;
    if (next === current.value) return;

    leaving.value = current.value;
    clearTimeout(leavingTimer);
    leavingTimer = setTimeout(() => (leaving.value = null), FADE_MS);
    current.value = next;
};

const stop = () => clearInterval(timer);
const start = () => {
    stop();
    if (autoplaying.value) timer = setInterval(() => go(current.value + 1), AUTOPLAY_MS);
};

// Ação do usuário: troca e reinicia a contagem.
const userGo = (index: number) => {
    go(index);
    start();
};

const pause = () => {
    paused.value = true;
    stop();
};
const resume = () => {
    paused.value = false;
    start();
};

const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'ArrowLeft') userGo(current.value - 1);
    if (event.key === 'ArrowRight') userGo(current.value + 1);
};

onMounted(() => {
    reducedMotion.value = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    start();
});

onBeforeUnmount(() => {
    stop();
    clearTimeout(leavingTimer);
});
</script>

<template>
    <section
        class="relative"
        aria-roledescription="carrossel"
        aria-label="Destaques"
        @mouseenter="pause"
        @mouseleave="resume"
        @focusin="pause"
        @focusout="resume"
        @keydown="onKeydown"
    >
        <div class="hero relative h-[460px] w-full overflow-hidden bg-night sm:h-[540px] lg:h-[620px]" :aria-live="autoplaying ? 'off' : 'polite'">
            <div
                v-for="(slide, index) in slides"
                :key="slide.id ?? index"
                :class="['slide absolute inset-0', { 'is-active': index === current, 'is-leaving': index === leaving, reduced: reducedMotion }]"
                role="group"
                aria-roledescription="slide"
                :aria-label="`${index + 1} de ${slides.length}`"
                :aria-hidden="index !== current"
            >
                <picture>
                    <source v-if="slide.image_mobile" media="(max-width: 767px)" :srcset="slide.image_mobile" />
                    <img
                        :src="slide.image"
                        :srcset="slide.srcset ?? undefined"
                        alt=""
                        width="1920"
                        height="720"
                        sizes="100vw"
                        class="bg absolute inset-0 h-full w-full object-cover"
                        :loading="index === 0 ? 'eager' : 'lazy'"
                        :fetchpriority="index === 0 ? 'high' : 'auto'"
                    />
                </picture>
                <div class="absolute inset-0 bg-gradient-to-r from-black/70 via-black/30 to-transparent" />
                <div class="site-container relative flex h-full items-center pt-10 md:px-20">
                    <div class="max-w-xl text-white">
                        <p v-if="slide.eyebrow" class="text-sm font-bold tracking-widest text-sky-300">{{ slide.eyebrow }}</p>
                        <h2 class="mt-3 text-[2.25rem] font-black leading-tight sm:text-5xl">{{ slide.title }}</h2>
                        <p v-if="slide.subtitle" class="mt-4 text-lg font-light text-white/85">{{ slide.subtitle }}</p>
                        <component
                            v-if="slide.button_url && slide.button_label"
                            :is="isExternal(slide.button_url) ? 'a' : Link"
                            :href="slide.button_url"
                            class="btn mt-8"
                            :tabindex="index === current ? 0 : -1"
                        >
                            {{ slide.button_label }}
                        </component>
                    </div>
                </div>
            </div>

            <template v-if="slides.length > 1">
                <button
                    type="button"
                    class="absolute left-4 top-1/2 z-10 hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-black/55 text-white hover:bg-brand md:grid"
                    aria-label="Slide anterior"
                    @click="userGo(current - 1)"
                >
                    <ChevronLeft class="size-6" :stroke-width="1.75" />
                </button>
                <button
                    type="button"
                    class="absolute right-24 top-1/2 z-10 hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-black/55 text-white hover:bg-brand md:grid"
                    aria-label="Próximo slide"
                    @click="userGo(current + 1)"
                >
                    <ChevronRight class="size-6" :stroke-width="1.75" />
                </button>
                <div class="absolute bottom-6 left-1/2 z-10 flex -translate-x-1/2 gap-2" role="tablist" aria-label="Escolher slide">
                    <button
                        v-for="(_, index) in slides"
                        :key="index"
                        type="button"
                        role="tab"
                        :aria-selected="index === current"
                        :aria-label="`Slide ${index + 1}`"
                        :class="[
                            'relative h-1.5 w-8 rounded-full transition before:absolute before:-inset-3',
                            index === current ? 'bg-white' : 'bg-white/50 hover:bg-white/75',
                        ]"
                        @click="userGo(index)"
                    />
                </div>
            </template>
        </div>
    </section>
</template>

<style scoped>
/* Fade entre slides e zoom suave no slide ativo (portado de docs/referencia-home-v2.html). */
.slide {
    opacity: 0;
    visibility: hidden;
    transition:
        opacity 1s ease,
        visibility 1s;
}
.slide.is-active {
    opacity: 1;
    visibility: visible;
    z-index: 1;
}
.slide .bg {
    transform: scale(1);
}
.slide.is-active .bg {
    animation: kenburns 8s ease-out forwards;
}
/* O slide que sai mantém o zoom enquanto some, para não haver "pulo". */
.slide.is-leaving {
    opacity: 0;
    visibility: visible;
}
.slide.is-leaving .bg {
    transform: scale(1.08);
}
.slide.reduced .bg,
.slide.reduced.is-active .bg {
    animation: none;
    transform: none;
}
@keyframes kenburns {
    from {
        transform: scale(1);
    }
    to {
        transform: scale(1.08);
    }
}
@media (prefers-reduced-motion: reduce) {
    .slide .bg,
    .slide.is-active .bg {
        animation: none;
    }
}
</style>
