<script setup lang="ts">
import CtaBar from '@/components/site/CtaBar.vue';
import SiteIcon from '@/components/site/SiteIcon.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    service: { slug: string; icon: string; title: string; summary: string; body: string };
    others: { slug: string; title: string }[];
}>();
</script>

<template>
    <Head :title="service.title">
        <meta name="description" :content="service.summary" />
    </Head>

    <SiteLayout :title="service.title" :breadcrumbs="[{ label: 'Serviços', href: '/servicos' }, { label: service.title }]">
        <section class="site-container grid gap-10 py-16 lg:grid-cols-[1fr_320px]">
            <article>
                <SiteIcon :name="service.icon" class="size-14 text-brand" />
                <p class="mt-6 text-lg leading-8 text-ink">{{ service.summary }}</p>
                <p class="mt-4 text-base leading-7 text-mute">{{ service.body }}</p>
                <Link v-if="service.slug === 'conserto-de-placas-eletronicas'" href="/downloads" class="btn mt-8"
                    >Baixar o relatório de defeitos</Link
                >
            </article>
            <aside class="bg-brand-soft p-6" aria-labelledby="outros-servicos">
                <h2 id="outros-servicos" class="text-lg font-bold">Outros serviços</h2>
                <ul class="mt-4 grid gap-2">
                    <li v-for="other in others" :key="other.slug">
                        <Link :href="`/servicos/${other.slug}`" class="text-base text-brand-dark hover:underline">{{ other.title }}</Link>
                    </li>
                </ul>
            </aside>
        </section>

        <div class="pb-16"><CtaBar text="Fale com a nossa equipe técnica" label="Entrar em contato" /></div>
    </SiteLayout>
</template>
