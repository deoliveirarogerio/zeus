<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen } from 'lucide-vue-next';

/**
 * Página provisória de /blog até o blog ficar pronto (Etapa 7).
 * Fica fora dos buscadores (noindex).
 */
</script>

<template>
    <Head title="Blog">
        <meta name="robots" content="noindex, follow" />
    </Head>

    <SiteLayout title="Blog" :breadcrumbs="[{ label: 'Blog' }]">
        <section class="site-container py-16">
            <div class="mx-auto max-w-2xl bg-white p-8 text-center shadow-card sm:p-12">
                <BookOpen class="mx-auto size-16 text-brand-dark" :stroke-width="1.25" aria-hidden="true" />
                <h2 class="mt-4 text-2xl font-black">Em breve: notícias e curiosidades</h2>
                <p class="mt-4 text-base leading-7 text-mute">
                    Estamos preparando artigos sobre comandos, placas eletrônicas e modernização de elevadores. Enquanto isso, conheça os nossos
                    produtos ou fale com a nossa equipe.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <Link href="/produtos" class="btn">Ver produtos</Link>
                    <Link
                        href="/contato"
                        class="inline-flex items-center border-2 border-brand-dark px-7 py-2.5 text-sm font-bold text-brand-dark hover:bg-brand-soft"
                    >
                        Fale conosco
                    </Link>
                </div>
            </div>
        </section>
    </SiteLayout>
</template>
