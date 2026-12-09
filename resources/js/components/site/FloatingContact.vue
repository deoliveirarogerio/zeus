<script setup lang="ts">
import { useSite } from '@/composables/useSite';
import { Link } from '@inertiajs/vue3';
import { Mail, MessageCircle, ReceiptText } from 'lucide-vue-next';

const { site, whatsappLink } = useSite();
const message = 'Olá! Vim pelo site da Zeus Comandos e gostaria de atendimento.';
</script>

<template>
    <!-- Desktop/tablet: barra lateral fixa à direita. -->
    <aside
        class="fixed right-0 top-1/2 z-40 hidden -translate-y-1/2 flex-col overflow-hidden rounded-l-lg bg-white text-center text-[10px] shadow-pill md:flex"
        aria-label="Contato rápido"
    >
        <a
            v-if="site.contact.whatsapp"
            :href="whatsappLink(message) ?? undefined"
            target="_blank"
            rel="noopener"
            class="grid w-14 place-items-center gap-0.5 px-1 py-3 hover:bg-brand-soft"
        >
            <MessageCircle class="size-6 text-emerald-600" :stroke-width="1.5" aria-hidden="true" />WhatsApp
        </a>
        <a
            v-if="site.contact.email"
            :href="`mailto:${site.contact.email}`"
            class="grid w-14 place-items-center gap-0.5 border-t border-slate-100 px-1 py-3 hover:bg-brand-soft"
        >
            <Mail class="size-6 text-brand" :stroke-width="1.5" aria-hidden="true" />E-mail
        </a>
        <Link href="/orcamento" class="grid w-14 place-items-center gap-0.5 border-t border-slate-100 px-1 py-3 hover:bg-brand-soft">
            <ReceiptText class="size-6 text-brand" :stroke-width="1.5" aria-hidden="true" />Orçamento
        </Link>
    </aside>

    <!-- Celular: botão flutuante de WhatsApp. -->
    <a
        v-if="site.contact.whatsapp"
        :href="whatsappLink(message) ?? undefined"
        target="_blank"
        rel="noopener"
        class="fixed bottom-4 right-4 z-40 grid size-14 place-items-center rounded-full bg-emerald-600 text-white shadow-pill md:hidden"
        aria-label="Conversar no WhatsApp"
    >
        <MessageCircle class="size-7" :stroke-width="1.75" />
    </a>
</template>
