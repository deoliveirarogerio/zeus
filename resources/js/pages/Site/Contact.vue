<script setup lang="ts">
import { useSite } from '@/composables/useSite';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { telHref } from '@/lib/format';
import { Head } from '@inertiajs/vue3';
import { Mail, MapPin, MessageCircle, Phone } from 'lucide-vue-next';

const { site, whatsappDisplay, whatsappLink, fullAddress } = useSite();

// Formulário de contato (LGPD, captcha) e mapa sob demanda entram na Etapa 8.
</script>

<template>
    <Head title="Contato">
        <meta name="description" content="Fale com a Shadow Sistemas: telefone, WhatsApp, e-mail e endereço em São Paulo/SP." />
    </Head>

    <SiteLayout title="Fale conosco" description="Atendimento para todo o Brasil e América Latina." :breadcrumbs="[{ label: 'Contato' }]">
        <section class="site-container grid gap-6 py-16 sm:grid-cols-2 lg:grid-cols-4">
            <article v-if="site.contact.phones.length" class="bg-white p-6 shadow-card">
                <Phone class="size-8 text-brand" :stroke-width="1.5" aria-hidden="true" />
                <h2 class="mt-4 text-lg font-bold">Telefone</h2>
                <ul class="mt-2 grid gap-1 text-base">
                    <li v-for="phone in site.contact.phones" :key="phone">
                        <a :href="telHref(phone)" class="text-brand-dark hover:underline">{{ phone }}</a>
                    </li>
                </ul>
            </article>
            <article v-if="site.contact.whatsapp" class="bg-white p-6 shadow-card">
                <MessageCircle class="size-8 text-emerald-600" :stroke-width="1.5" aria-hidden="true" />
                <h2 class="mt-4 text-lg font-bold">WhatsApp</h2>
                <a :href="whatsappLink() ?? undefined" target="_blank" rel="noopener" class="mt-2 block text-base text-brand-dark hover:underline">
                    {{ whatsappDisplay }}
                </a>
            </article>
            <article v-if="site.contact.email" class="bg-white p-6 shadow-card">
                <Mail class="size-8 text-brand" :stroke-width="1.5" aria-hidden="true" />
                <h2 class="mt-4 text-lg font-bold">E-mail</h2>
                <a :href="`mailto:${site.contact.email}`" class="mt-2 block break-all text-base text-brand-dark hover:underline">{{
                    site.contact.email
                }}</a>
            </article>
            <article v-if="fullAddress" class="bg-white p-6 shadow-card">
                <MapPin class="size-8 text-brand" :stroke-width="1.5" aria-hidden="true" />
                <h2 class="mt-4 text-lg font-bold">Endereço</h2>
                <address class="mt-2 text-base not-italic text-mute">{{ fullAddress }}</address>
            </article>
        </section>
    </SiteLayout>
</template>
