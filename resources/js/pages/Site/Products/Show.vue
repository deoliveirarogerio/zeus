<script setup lang="ts">
import CtaBar from '@/components/site/CtaBar.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import { useSite } from '@/composables/useSite';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Check, MessageCircle, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    product: {
        slug: string;
        name: string;
        summary: string;
        image: string;
        attributes: Record<string, string>;
        features?: string[];
        options?: string[];
    };
    category: { slug: string; name: string };
    related: ProductCardData[];
}>();

const page = usePage<SharedData>();
const { whatsappLink } = useSite();

const whatsappHref = computed(() => {
    const url = `${page.props.ziggy.url}/produtos/${props.category.slug}/${props.product.slug}`;
    return whatsappLink(`Olá! Tenho interesse no produto ${props.product.name}. ${url}`);
});

// Galeria com zoom entra na Etapa 4, com as fotos reais.
// "Adicionar ao orçamento" (lista de orçamento) entra na Etapa 5.
</script>

<template>
    <Head :title="product.name">
        <meta name="description" :content="product.summary" />
    </Head>

    <SiteLayout
        :title="product.name"
        :breadcrumbs="[
            { label: 'Produtos', href: '/produtos' },
            { label: category.name, href: `/produtos/${category.slug}` },
            { label: product.name },
        ]"
    >
        <section class="site-container grid gap-10 py-16 lg:grid-cols-2">
            <div class="border border-slate-200 p-6">
                <img :src="product.image" :alt="product.name" width="600" height="600" class="mx-auto aspect-square w-full max-w-md object-contain" />
            </div>

            <div>
                <p class="eyebrow">{{ category.name }}</p>
                <p class="mt-3 text-lg leading-8">{{ product.summary }}</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <Link href="/contato" class="btn"><Plus class="size-5" aria-hidden="true" />Solicitar orçamento</Link>
                    <a
                        v-if="whatsappHref"
                        :href="whatsappHref"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center justify-center gap-2 border-2 border-emerald-700 px-7 py-2.5 text-sm font-bold text-emerald-800 transition hover:bg-emerald-50"
                    >
                        <MessageCircle class="size-5" aria-hidden="true" />Pedir no WhatsApp
                    </a>
                </div>

                <h2 class="mt-10 text-xl font-black">Ficha técnica</h2>
                <table class="mt-4 w-full border-collapse text-left text-base">
                    <tbody>
                        <tr v-for="(value, name) in product.attributes" :key="name" class="border-b border-slate-200">
                            <th scope="row" class="w-2/5 py-3 pr-4 align-top font-bold">{{ name }}</th>
                            <td class="py-3 text-mute">{{ value }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="product.features?.length" class="bg-brand-soft py-16">
            <div class="site-container grid gap-10 lg:grid-cols-[2fr_1fr]">
                <div>
                    <h2 class="text-2xl font-black">Funções</h2>
                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        <li v-for="feature in product.features" :key="feature" class="flex gap-2 text-base">
                            <Check class="mt-0.5 size-5 shrink-0 text-brand-dark" aria-hidden="true" />{{ feature }}
                        </li>
                    </ul>
                </div>
                <div v-if="product.options?.length">
                    <h2 class="text-2xl font-black">Opcionais</h2>
                    <ul class="mt-6 grid gap-3">
                        <li v-for="option in product.options" :key="option" class="flex gap-2 text-base">
                            <Plus class="mt-0.5 size-5 shrink-0 text-brand-dark" aria-hidden="true" />{{ option }}
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <ProductGrid v-if="related.length" :products="related" eyebrow="Mesma categoria" title="Produtos relacionados" />

        <div class="pb-16"><CtaBar /></div>
    </SiteLayout>
</template>
