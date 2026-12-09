<script setup lang="ts">
import CtaBar from '@/components/site/CtaBar.vue';
import type { ProductCardData } from '@/components/site/ProductCard.vue';
import ProductGallery, { type GalleryImage } from '@/components/site/ProductGallery.vue';
import ProductGrid from '@/components/site/ProductGrid.vue';
import AddToQuoteButton from '@/components/site/quote/AddToQuoteButton.vue';
import { useSite } from '@/composables/useSite';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Download, FileText, MessageCircle, ReceiptText } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    product: {
        id: number;
        slug: string;
        name: string;
        sku: string | null;
        summary: string | null;
        description: string | null;
        seo_title: string | null;
        seo_description: string | null;
        url: string;
        image: string;
        images: GalleryImage[];
        specs: { name: string; value: string }[];
        downloads: { id: number; title: string; type: string; url: string | null; extension: string | null }[];
    };
    category: { slug: string; name: string };
    parentCategory: { slug: string; name: string } | null;
    related: ProductCardData[];
    jsonLd: Record<string, unknown>;
}>();

const page = usePage<SharedData>();
const { whatsappLink } = useSite();

const absoluteUrl = computed(() => `${page.props.ziggy.url}${props.product.url}`);

// Mensagem do WhatsApp com nome, código e endereço da página (seção 10.2).
const whatsappHref = computed(() => {
    const sku = props.product.sku ? ` (código ${props.product.sku})` : '';
    return whatsappLink(`Olá! Tenho interesse no produto ${props.product.name}${sku}. ${absoluteUrl.value}`);
});

const description = computed(() => props.product.seo_description || props.product.summary || props.product.name);

// "<" escapado para o JSON não fechar a tag <script>. O <Head> do Inertia grava o texto sem escapar.
const jsonLdText = computed(() => JSON.stringify(props.jsonLd).replace(/</g, '\\u003c'));

const breadcrumbs = computed(() => [
    { label: 'Produtos', href: '/produtos' },
    ...(props.parentCategory ? [{ label: props.parentCategory.name, href: `/produtos/${props.parentCategory.slug}` }] : []),
    { label: props.category.name, href: `/produtos/${props.category.slug}` },
    { label: props.product.name },
]);

const quantity = ref(1);
</script>

<template>
    <Head :title="product.seo_title || product.name">
        <meta name="description" :content="description" />
        <link rel="canonical" :href="absoluteUrl" />
        <meta property="og:type" content="product" />
        <meta property="og:title" :content="product.seo_title || product.name" />
        <meta property="og:description" :content="description" />
        <meta property="og:url" :content="absoluteUrl" />
        <meta property="og:image" :content="product.image" />
        <component :is="'script'" type="application/ld+json" head-key="json-ld">{{ jsonLdText }}</component>
    </Head>

    <SiteLayout :title="product.name" :breadcrumbs="breadcrumbs">
        <section class="site-container grid gap-10 py-16 lg:grid-cols-2">
            <ProductGallery :images="product.images" :fallback="product.image" :name="product.name" />

            <div>
                <p class="eyebrow">{{ category.name }}</p>
                <p v-if="product.sku" class="mt-2 text-sm text-mute">
                    Código: <strong class="text-ink">{{ product.sku }}</strong>
                </p>
                <p v-if="product.summary" class="mt-3 text-lg leading-8">{{ product.summary }}</p>

                <div class="mt-8 flex flex-wrap items-end gap-3">
                    <div>
                        <label for="quantidade" class="block text-sm font-bold">Quantidade</label>
                        <input
                            id="quantidade"
                            v-model.number="quantity"
                            type="number"
                            min="1"
                            max="9999"
                            inputmode="numeric"
                            class="mt-1 h-12 w-24 border border-slate-300 px-3 text-base focus:border-brand"
                        />
                    </div>
                    <AddToQuoteButton
                        :product="{ id: product.id, name: product.name, sku: product.sku, image: product.image, url: product.url }"
                        :quantity="quantity || 1"
                    />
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
                <Link href="/orcamento" class="mt-3 inline-flex items-center gap-1 text-sm font-bold text-brand-dark hover:underline">
                    <ReceiptText class="size-4" aria-hidden="true" />Ver lista de orçamento
                </Link>

                <template v-if="product.specs.length">
                    <h2 class="mt-10 text-xl font-black">Ficha técnica</h2>
                    <table class="mt-4 w-full border-collapse text-left text-base">
                        <tbody>
                            <tr v-for="spec in product.specs" :key="spec.name" class="border-b border-slate-200">
                                <th scope="row" class="w-2/5 py-3 pr-4 align-top font-bold">{{ spec.name }}</th>
                                <td class="py-3 text-mute">{{ spec.value }}</td>
                            </tr>
                        </tbody>
                    </table>
                </template>

                <template v-if="product.downloads.length">
                    <h2 class="mt-10 text-xl font-black">Downloads</h2>
                    <ul class="mt-4 grid gap-2">
                        <li v-for="file in product.downloads" :key="file.id" class="flex items-center gap-3 border border-slate-200 p-3">
                            <FileText class="size-6 shrink-0 text-brand-dark" :stroke-width="1.5" aria-hidden="true" />
                            <span class="flex-1 text-base">
                                {{ file.title }}
                                <span class="block text-sm text-mute"
                                    >{{ file.type }}<template v-if="file.extension"> · {{ file.extension }}</template></span
                                >
                            </span>
                            <a
                                v-if="file.url"
                                :href="file.url"
                                class="inline-flex items-center gap-1 text-sm font-bold text-brand-dark hover:underline"
                            >
                                <Download class="size-4" aria-hidden="true" />Baixar
                            </a>
                            <span v-else class="text-sm text-mute">Em breve</span>
                        </li>
                    </ul>
                </template>
            </div>
        </section>

        <section v-if="product.description" class="bg-brand-soft py-16">
            <div class="site-container">
                <h2 class="text-2xl font-black">Descrição</h2>
                <div class="rich-text mt-6 max-w-4xl" v-html="product.description" />
            </div>
        </section>

        <ProductGrid v-if="related.length" :products="related" eyebrow="Mesma categoria" title="Produtos relacionados" />

        <div class="pb-16"><CtaBar /></div>
    </SiteLayout>
</template>
