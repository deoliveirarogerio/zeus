<script setup lang="ts">
import FloatingContact from '@/components/site/FloatingContact.vue';
import PageBanner from '@/components/site/PageBanner.vue';
import PillNav from '@/components/site/PillNav.vue';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import TopBar from '@/components/site/TopBar.vue';
import { useQuoteStore } from '@/stores/quote';
import { router } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Layout do site público.
 * - Páginas internas: passe `title` (e opcionalmente `description`/`breadcrumbs`) para a faixa do topo.
 * - Home: use o slot `hero` (HeroSlider) no lugar da faixa.
 * O menu em pílula fica sobreposto à borda superior do hero/faixa.
 */
defineProps<{
    title?: string;
    description?: string;
    breadcrumbs?: { label: string; href?: string }[];
}>();

const menuOpen = ref(false);

// Fecha o menu móvel ao navegar e com a tecla Esc (só no navegador; nada disso roda no SSR).
let removeNavigateListener: (() => void) | undefined;
// Lista de orçamento: lida do localStorage só no navegador.
const quote = useQuoteStore();

onMounted(() => {
    quote.load();
    removeNavigateListener = router.on('navigate', () => (menuOpen.value = false));
});
onBeforeUnmount(() => removeNavigateListener?.());
useEventListener('keydown', (event: KeyboardEvent) => {
    if (event.key === 'Escape') menuOpen.value = false;
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-ink">
        <a href="#conteudo" class="sr-only z-50 bg-brand-dark px-4 py-2 font-bold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Pular para o conteúdo
        </a>

        <TopBar />
        <SiteHeader :menu-open="menuOpen" @toggle-menu="menuOpen = !menuOpen" />

        <main id="conteudo" class="flex-1">
            <div class="relative">
                <PillNav :mobile-open="menuOpen" />
                <slot name="hero">
                    <PageBanner v-if="title" :title="title" :description="description" :breadcrumbs="breadcrumbs" />
                </slot>
            </div>
            <slot />
        </main>

        <SiteFooter />
        <FloatingContact />
    </div>
</template>
