<script setup lang="ts">
import CtaBar from '@/components/site/CtaBar.vue';
import SiteIcon from '@/components/site/SiteIcon.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { FileText } from 'lucide-vue-next';

defineProps<{
    services: { slug: string; icon: string; title: string; summary: string }[];
}>();
</script>

<template>
    <Head title="Serviços">
        <meta
            name="description"
            content="Conserto de placas eletrônicas, suporte técnico, projetos especiais e atendimento rápido para elevadores em todo o Brasil."
        />
    </Head>

    <SiteLayout
        title="Nossos serviços"
        description="Conserto de placas e módulos eletrônicos, suporte técnico e projetos especiais para elevadores."
        :breadcrumbs="[{ label: 'Serviços' }]"
    >
        <section class="site-container py-16">
            <div class="flex flex-col gap-4 bg-brand-soft p-6 sm:flex-row sm:items-center sm:justify-between">
                <p class="flex items-start gap-3 text-base">
                    <FileText class="mt-0.5 size-6 shrink-0 text-brand-dark" :stroke-width="1.5" aria-hidden="true" />
                    Para agilizar o conserto, preencha o relatório de descrição de defeitos e envie junto com a placa ou o módulo.
                </p>
                <Link href="/downloads" class="btn shrink-0">Baixar o relatório</Link>
            </div>

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="service in services" :key="service.slug" class="flex flex-col bg-white p-8 shadow-card">
                    <SiteIcon :name="service.icon" class="size-12 text-brand" />
                    <h2 class="mt-4 text-xl font-bold">{{ service.title }}</h2>
                    <p class="mt-3 flex-1 text-base leading-relaxed text-mute">{{ service.summary }}</p>
                    <Link :href="`/servicos/${service.slug}`" class="mt-5 text-sm font-bold text-brand-dark hover:underline">
                        Saiba mais <span class="sr-only">sobre {{ service.title }}</span>
                    </Link>
                </article>
            </div>
        </section>

        <div class="pb-16"><CtaBar text="Quer enviar uma placa para conserto?" label="Fale conosco" /></div>
    </SiteLayout>
</template>
