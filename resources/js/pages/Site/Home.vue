<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Comandos eletrônicos para elevadores" />

    <SiteLayout>
        <template #hero>
            <!-- Provisório: o HeroSlider (Etapa 3) substitui este bloco. -->
            <section class="relative h-[460px] w-full overflow-hidden bg-night sm:h-[540px] lg:h-[620px]" aria-label="Destaques">
                <div class="absolute inset-0 bg-gradient-to-r from-night via-brand-dark/80 to-night" />
                <div class="site-container relative flex h-full items-center pt-10">
                    <div class="max-w-xl text-white">
                        <p class="text-sm font-bold tracking-widest text-sky-300">ZEUS VVVF</p>
                        <h1 class="mt-3 text-4xl font-black leading-tight sm:text-5xl">Comando eletrônico avançado para elevadores</h1>
                        <p class="mt-4 text-lg font-light text-white/85">
                            Controle de velocidade para novas instalações e modernização, com suporte técnico dedicado.
                        </p>
                    </div>
                </div>
            </section>
        </template>

        <section class="site-container py-24 text-center">
            <p class="eyebrow">Em construção</p>
            <h2 class="title mt-1">As seções da home chegam nas próximas etapas</h2>
        </section>
    </SiteLayout>
</template>
