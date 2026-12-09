<script setup lang="ts">
/**
 * Layout do site público.
 * Etapa 2 completa este layout com TopBar, SiteHeader, PillNav, SiteFooter e FloatingContact.
 */
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-ink">
        <a href="#conteudo" class="sr-only z-50 bg-brand-dark px-4 py-2 font-bold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Pular para o conteúdo
        </a>

        <header class="bg-brand text-white">
            <div class="site-container flex h-10 items-center text-sm">Shadow Sistemas</div>
        </header>

        <main id="conteudo" class="flex-1">
            <slot />
        </main>

        <footer class="bg-night text-white/80">
            <div class="site-container py-8 text-sm">&copy; {{ new Date().getFullYear() }} Shadow Sistemas. Todos os direitos reservados.</div>
        </footer>
    </div>
</template>
