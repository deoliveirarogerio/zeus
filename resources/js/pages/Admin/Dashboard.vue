<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import QuoteStatusBadge from '@/components/admin/QuoteStatusBadge.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';

defineProps<{
    quotes: {
        by_status: { value: string; label: string; total: number }[];
        new_count: number;
        latest: { id: number; protocol: string; name: string; created_at: string }[];
        top_products: { name: string; total: number }[];
    } | null;
    products: { active: number; inactive: number; without_photo: number } | null;
    downloads: { title: string; total: number }[] | null;
}>();

const page = usePage<SharedData>();
</script>

<template>
    <Head title="Painel" />

    <AdminLayout :breadcrumbs="[{ title: 'Painel' }]">
        <PageHeader :title="`Olá, ${page.props.auth.user?.name}`" description="Resumo do site e atalhos." />

        <div class="grid gap-6 lg:grid-cols-2">
            <section v-if="quotes" class="border bg-white p-6 lg:col-span-2">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-lg font-black">Orçamentos nos últimos 30 dias</h2>
                    <Link :href="route('admin.quote-requests.index', { status: 'new' })" class="text-sm font-bold text-primary hover:underline">
                        {{ quotes.new_count }} aguardando atendimento
                    </Link>
                </div>
                <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <li v-for="status in quotes.by_status" :key="status.value">
                        <Link :href="route('admin.quote-requests.index', { status: status.value })" class="block border p-4 hover:bg-muted/40">
                            <span class="block text-3xl font-black text-ink">{{ status.total }}</span>
                            <QuoteStatusBadge :status="status.value" :label="status.label" class="mt-1" />
                        </Link>
                    </li>
                </ul>
            </section>

            <section v-if="quotes" class="border bg-white p-6">
                <h2 class="text-lg font-black">Pedidos novos</h2>
                <ul v-if="quotes.latest.length" class="mt-3 divide-y text-sm">
                    <li v-for="quote in quotes.latest" :key="quote.id" class="flex justify-between gap-3 py-2">
                        <Link :href="route('admin.quote-requests.show', quote.id)" class="font-bold hover:underline"
                            >{{ quote.protocol }} · {{ quote.name }}</Link
                        >
                        <span class="shrink-0 text-mute">{{ quote.created_at }}</span>
                    </li>
                </ul>
                <p v-else class="mt-3 text-sm text-mute">Nenhum pedido novo.</p>
            </section>

            <section v-if="quotes" class="border bg-white p-6">
                <h2 class="text-lg font-black">Produtos mais cotados <span class="text-sm font-normal text-mute">(90 dias)</span></h2>
                <ol v-if="quotes.top_products.length" class="mt-3 divide-y text-sm">
                    <li v-for="product in quotes.top_products" :key="product.name" class="flex justify-between gap-3 py-2">
                        <span>{{ product.name }}</span>
                        <span class="shrink-0 font-bold">{{ product.total }} pedido(s)</span>
                    </li>
                </ol>
                <p v-else class="mt-3 text-sm text-mute">Ainda sem pedidos com produtos.</p>
            </section>

            <section v-if="products" class="border bg-white p-6">
                <h2 class="text-lg font-black">Catálogo</h2>
                <dl class="mt-3 grid grid-cols-3 gap-3 text-center">
                    <div class="border p-3">
                        <dt class="text-xs text-mute">Ativos</dt>
                        <dd class="text-2xl font-black">{{ products.active }}</dd>
                    </div>
                    <div class="border p-3">
                        <dt class="text-xs text-mute">Inativos</dt>
                        <dd class="text-2xl font-black">{{ products.inactive }}</dd>
                    </div>
                    <div class="border p-3">
                        <dt class="text-xs text-mute">Sem foto</dt>
                        <dd class="text-2xl font-black">{{ products.without_photo }}</dd>
                    </div>
                </dl>
                <Link :href="route('admin.products.index')" class="mt-3 inline-block text-sm font-bold text-primary hover:underline"
                    >Gerenciar produtos</Link
                >
            </section>

            <section v-if="downloads" class="border bg-white p-6">
                <h2 class="text-lg font-black">Downloads mais baixados</h2>
                <ol v-if="downloads.length" class="mt-3 divide-y text-sm">
                    <li v-for="item in downloads" :key="item.title" class="flex justify-between gap-3 py-2">
                        <span>{{ item.title }}</span><span class="shrink-0 font-bold">{{ item.total }}×</span>
                    </li>
                </ol>
                <p v-else class="mt-3 text-sm text-mute">Nenhum download ainda.</p>
            </section>
        </div>
    </AdminLayout>
</template>
