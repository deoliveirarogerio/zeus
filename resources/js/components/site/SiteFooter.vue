<script setup lang="ts">
import { siteNav } from '@/components/site/siteNav';
import SocialIcon from '@/components/site/SocialIcon.vue';
import { socialLabels, useSite } from '@/composables/useSite';
import { telHref } from '@/lib/format';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronUp, Mail, MapPin, MessageCircle, Phone } from 'lucide-vue-next';

const page = usePage<SharedData>();
const { site, whatsappDisplay, whatsappLink, fullAddress, socials } = useSite();

const backToTop = () => window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
</script>

<template>
    <footer class="bg-night text-base text-white/75">
        <div class="site-container grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-2xl font-black text-white">ZEUS <span class="text-brand">COMANDOS</span></p>
                <p class="mt-1 text-sm uppercase tracking-widest">{{ site.company.name }}</p>
                <p v-if="site.company.tagline" class="mt-5 text-sm">{{ site.company.tagline }}</p>
                <div v-if="socials.length" class="mt-5 flex gap-2">
                    <a
                        v-for="social in socials"
                        :key="social.network"
                        :href="social.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        :aria-label="socialLabels[social.network]"
                        class="grid size-8 place-items-center bg-brand text-white hover:bg-brand-dark"
                    >
                        <SocialIcon :network="social.network" class="size-4" />
                    </a>
                </div>
            </div>

            <nav aria-label="Navegação rápida">
                <h2 class="font-bold text-white">Navegação rápida</h2>
                <ul class="mt-4 grid gap-2 text-sm">
                    <li v-for="item in siteNav" :key="item.href">
                        <Link :href="item.href" class="hover:text-white">• {{ item.label }}</Link>
                    </li>
                </ul>
            </nav>

            <nav aria-label="Categorias">
                <h2 class="font-bold text-white">Categorias</h2>
                <ul class="mt-4 grid gap-2 text-sm">
                    <li v-for="category in page.props.navCategories" :key="category.href">
                        <Link :href="category.href" class="hover:text-white">• {{ category.name }}</Link>
                    </li>
                    <li><Link href="/servicos" class="hover:text-white">• Serviços</Link></li>
                    <li><Link href="/orcamento" class="hover:text-white">• Solicitar orçamento</Link></li>
                </ul>
            </nav>

            <div>
                <h2 class="font-bold text-white">Fale conosco</h2>
                <ul class="mt-4 grid gap-3 text-sm">
                    <li v-if="site.contact.phones.length" class="flex gap-2">
                        <Phone class="size-4 shrink-0 text-brand" :stroke-width="1.5" aria-hidden="true" />
                        <span>
                            <template v-for="(phone, index) in site.contact.phones" :key="phone">
                                <template v-if="index > 0"> / </template>
                                <a :href="telHref(phone)" class="hover:text-white">{{ phone }}</a>
                            </template>
                        </span>
                    </li>
                    <li v-if="site.contact.whatsapp" class="flex gap-2">
                        <MessageCircle class="size-4 shrink-0 text-brand" :stroke-width="1.5" aria-hidden="true" />
                        <a :href="whatsappLink() ?? undefined" target="_blank" rel="noopener" class="hover:text-white"
                            >WhatsApp {{ whatsappDisplay }}</a
                        >
                    </li>
                    <li v-if="site.contact.email" class="flex gap-2">
                        <Mail class="size-4 shrink-0 text-brand" :stroke-width="1.5" aria-hidden="true" />
                        <a :href="`mailto:${site.contact.email}`" class="hover:text-white">{{ site.contact.email }}</a>
                    </li>
                    <li v-if="fullAddress" class="flex gap-2">
                        <MapPin class="size-4 shrink-0 text-brand" :stroke-width="1.5" aria-hidden="true" />
                        <address class="not-italic">{{ fullAddress }}</address>
                    </li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10 py-4">
            <div class="site-container flex items-center justify-between gap-4 text-sm">
                <p>
                    © {{ new Date().getFullYear() }} {{ site.company.name }}. Todos os direitos reservados.
                    <template v-if="site.company.document"> CNPJ {{ site.company.document }}.</template>
                </p>
                <button
                    type="button"
                    class="grid size-9 shrink-0 place-items-center bg-brand text-white hover:bg-brand-dark"
                    aria-label="Voltar ao topo"
                    @click="backToTop"
                >
                    <ChevronUp class="size-5" :stroke-width="1.75" />
                </button>
            </div>
        </div>
    </footer>
</template>
