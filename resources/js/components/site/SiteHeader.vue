<script setup lang="ts">
import QuoteBadge from '@/components/site/quote/QuoteBadge.vue';
import SiteLogo from '@/components/site/SiteLogo.vue';
import SocialIcon from '@/components/site/SocialIcon.vue';
import { socialLabels, useSite } from '@/composables/useSite';
import { telHref } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { Mail, Menu, MessageCircle, Phone, X } from 'lucide-vue-next';

defineProps<{ menuOpen: boolean }>();
defineEmits<{ toggleMenu: [] }>();

const { site, whatsappDisplay, whatsappLink, socials } = useSite();
</script>

<template>
    <header class="relative z-30 bg-white">
        <div class="site-container flex flex-wrap items-center justify-between gap-x-8 gap-y-3 py-4 lg:pb-9">
            <Link href="/" class="leading-none" aria-label="Zeus Comandos — página inicial">
                <SiteLogo />
            </Link>

            <ul class="hidden flex-1 items-center justify-center gap-8 text-sm lg:flex">
                <li v-if="site.contact.email" class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center bg-brand text-white"
                        ><Mail class="size-5" :stroke-width="1.5" aria-hidden="true"
                    /></span>
                    <span>
                        <span class="block text-brand">E-mail</span>
                        <a class="font-bold hover:text-brand-dark" :href="`mailto:${site.contact.email}`">{{ site.contact.email }}</a>
                    </span>
                </li>
                <li v-if="site.contact.phones.length" class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center bg-brand text-white"
                        ><Phone class="size-5" :stroke-width="1.5" aria-hidden="true"
                    /></span>
                    <span>
                        <span class="block text-brand">Telefone</span>
                        <a class="font-bold hover:text-brand-dark" :href="telHref(site.contact.phones[0])">{{ site.contact.phones[0] }}</a>
                    </span>
                </li>
                <li v-if="site.contact.whatsapp" class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center bg-brand text-white">
                        <MessageCircle class="size-5" :stroke-width="1.5" aria-hidden="true" />
                    </span>
                    <span>
                        <span class="block text-brand">WhatsApp</span>
                        <a class="font-bold hover:text-brand-dark" :href="whatsappLink() ?? undefined" target="_blank" rel="noopener">{{
                            whatsappDisplay
                        }}</a>
                    </span>
                </li>
            </ul>

            <div class="flex items-center gap-3 text-brand">
                <a
                    v-for="social in socials"
                    :key="social.network"
                    :href="social.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    :aria-label="socialLabels[social.network]"
                    class="grid size-9 place-items-center rounded-full hover:bg-brand-soft"
                >
                    <SocialIcon :network="social.network" class="size-5" />
                </a>
                <QuoteBadge />
                <button
                    type="button"
                    class="grid size-10 place-items-center text-ink lg:hidden"
                    :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"
                    :aria-expanded="menuOpen"
                    aria-controls="menu-movel"
                    @click="$emit('toggleMenu')"
                >
                    <X v-if="menuOpen" class="size-7" :stroke-width="1.5" />
                    <Menu v-else class="size-7" :stroke-width="1.5" />
                </button>
            </div>
        </div>
    </header>
</template>
