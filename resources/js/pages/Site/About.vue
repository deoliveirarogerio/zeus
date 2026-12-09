<script setup lang="ts">
import CtaBar from '@/components/site/CtaBar.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { companyPhoto } from '@/lib/media';
import { Head } from '@inertiajs/vue3';
import { Check, Eye, Target } from 'lucide-vue-next';

defineProps<{
    company: {
        title: string;
        summary: string[];
        history: string[];
        years: number;
        counter: { value: string; label: string };
        mission: string;
        vision: string;
        values: { title: string; text: string }[];
        audience: string[];
    };
}>();
</script>

<template>
    <Head title="A Empresa">
        <meta
            name="description"
            content="Desde 1995, a Zeus Comandos conserta placas e módulos eletrônicos para elevadores e desenvolve o comando Zeus VVVF."
        />
    </Head>

    <SiteLayout title="A Empresa" :breadcrumbs="[{ label: 'A Empresa' }]">
        <section class="site-container grid items-start gap-10 py-16 lg:grid-cols-2">
            <div class="relative">
                <div class="absolute -left-2 -top-4 z-10 grid size-28 place-items-center bg-brand text-center text-white sm:-left-4">
                    <span>
                        <span class="block text-3xl font-black">{{ company.years }}+</span>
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
                    fetchpriority="high"
                    class="aspect-[3/2] w-full object-cover"
                />
            </div>
            <div>
                <h2 class="title">{{ company.title }}</h2>
                <p v-for="(paragraph, index) in [...company.summary, ...company.history]" :key="index" class="mt-4 text-base leading-7 text-mute">
                    {{ paragraph }}
                </p>
                <p class="mt-6 flex items-baseline gap-3">
                    <span class="text-2xl font-bold text-brand">{{ company.counter.value }}</span>
                    <span class="text-sm font-bold">{{ company.counter.label }}</span>
                </p>
            </div>
        </section>

        <section class="bg-brand-soft py-16">
            <div class="site-container grid gap-6 md:grid-cols-2">
                <article class="bg-white p-8 shadow-card">
                    <Target class="size-10 text-brand" :stroke-width="1.25" aria-hidden="true" />
                    <h2 class="mt-4 text-2xl font-black">Missão</h2>
                    <p class="mt-3 text-base leading-7 text-mute">{{ company.mission }}</p>
                </article>
                <article class="bg-white p-8 shadow-card">
                    <Eye class="size-10 text-brand" :stroke-width="1.25" aria-hidden="true" />
                    <h2 class="mt-4 text-2xl font-black">Visão</h2>
                    <p class="mt-3 text-base leading-7 text-mute">{{ company.vision }}</p>
                </article>
            </div>
        </section>

        <section class="site-container py-16">
            <p class="eyebrow text-center">No que acreditamos</p>
            <h2 class="title mt-1 text-center">Nossos valores</h2>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <article v-for="value in company.values" :key="value.title" class="border-t-4 border-brand bg-white p-6 shadow-card">
                    <h3 class="text-lg font-bold">{{ value.title }}</h3>
                    <p class="mt-3 text-base leading-relaxed text-mute">{{ value.text }}</p>
                </article>
            </div>
        </section>

        <section class="site-container pb-16">
            <h2 class="text-2xl font-black">Quem atendemos</h2>
            <p class="mt-2 text-base text-mute">Em todo o Brasil e na América Latina.</p>
            <ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <li v-for="item in company.audience" :key="item" class="flex items-center gap-2 bg-brand-soft px-4 py-3 text-base font-bold">
                    <Check class="size-5 shrink-0 text-brand-dark" aria-hidden="true" />{{ item }}
                </li>
            </ul>
        </section>

        <div class="pb-16"><CtaBar text="Precisa de conserto, comando ou indicadores?" label="Fale conosco" /></div>
    </SiteLayout>
</template>
