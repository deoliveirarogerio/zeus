<script setup lang="ts">
import { useSite } from '@/composables/useSite';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheck, MessageCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ protocol: string }>();

const { whatsappLink } = useSite();
const whatsappHref = computed(() => whatsappLink(`Olá! Acabei de enviar o pedido de orçamento ${props.protocol} pelo site.`));
</script>

<template>
    <Head title="Pedido enviado">
        <meta name="robots" content="noindex" />
    </Head>

    <SiteLayout title="Pedido enviado" :breadcrumbs="[{ label: 'Orçamento', href: '/orcamento' }, { label: 'Pedido enviado' }]">
        <section class="site-container py-16">
            <div class="mx-auto max-w-2xl bg-white p-8 text-center shadow-card sm:p-12">
                <CircleCheck class="mx-auto size-16 text-emerald-600" :stroke-width="1.25" aria-hidden="true" />
                <h2 class="mt-4 text-2xl font-black">Recebemos o seu pedido!</h2>
                <p class="mt-4 text-base">Número do protocolo:</p>
                <p class="mt-1 text-3xl font-black tracking-wide text-brand-dark">{{ protocol }}</p>
                <p class="mt-6 text-base text-mute">
                    Enviamos uma confirmação para o seu e-mail. A equipe comercial vai responder com valores e prazos. Se for urgente, mande o
                    protocolo pelo WhatsApp.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a
                        v-if="whatsappHref"
                        :href="whatsappHref"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-2 bg-emerald-700 px-7 py-3 text-sm font-bold text-white hover:bg-emerald-800"
                    >
                        <MessageCircle class="size-5" aria-hidden="true" />Enviar o protocolo no WhatsApp
                    </a>
                    <Link
                        href="/produtos"
                        class="inline-flex items-center border-2 border-brand-dark px-7 py-2.5 text-sm font-bold text-brand-dark hover:bg-brand-soft"
                    >
                        Voltar aos produtos
                    </Link>
                </div>
            </div>
        </section>
    </SiteLayout>
</template>
