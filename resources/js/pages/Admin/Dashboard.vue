<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';

const page = usePage<SharedData>();
</script>

<template>
    <Head title="Painel" />

    <AdminLayout :breadcrumbs="[{ title: 'Painel' }]">
        <PageHeader :title="`Olá, ${page.props.auth.user?.name}`" description="Resumo do site e atalhos." />

        <div class="border border-dashed bg-white p-10 text-center text-sm text-mute">
            Os indicadores (orçamentos por status, produtos mais cotados, artigos mais lidos e downloads) aparecem aqui conforme os módulos forem
            liberados.
        </div>
    </AdminLayout>
</template>
