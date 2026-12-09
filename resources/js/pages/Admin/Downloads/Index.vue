<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { formatBytes } from '@/lib/format';
import type { Option, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface DownloadRow {
    id: number;
    title: string;
    type: string;
    active: boolean;
    has_file: boolean;
    original_name: string | null;
    size: number | null;
    downloads_count: number;
    products_count: number;
}

const props = defineProps<{
    downloads: Paginated<DownloadRow>;
    filters: { q?: string; type?: string };
    types: Option[];
}>();

const filters = reactive({ q: props.filters.q ?? '', type: props.filters.type ?? '' });

watchDebounced(
    filters,
    () => {
        const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
        router.get(route('admin.downloads.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    },
    { debounce: 300 },
);

const toDelete = ref<DownloadRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (download: DownloadRow) => {
    toDelete.value = download;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.downloads.destroy', toDelete.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Downloads" />

    <AdminLayout :breadcrumbs="[{ title: 'Downloads' }]">
        <PageHeader title="Downloads" description="Manuais, catálogos, fichas técnicas e formulários da página Downloads.">
            <template #actions>
                <Button as-child>
                    <Link :href="route('admin.downloads.create')"><Plus />Novo download</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="mb-4 grid gap-3 sm:grid-cols-[1fr_220px]">
            <Input v-model="filters.q" type="search" placeholder="Buscar por título" aria-label="Buscar downloads" />
            <NativeSelect v-model="filters.type" aria-label="Filtrar por tipo">
                <option value="">Todos os tipos</option>
                <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
            </NativeSelect>
        </div>

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Título</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold md:table-cell">Arquivo</th>
                        <th scope="col" class="px-4 py-3 font-bold">Baixado</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="download in downloads.data" :key="download.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <span class="block font-bold text-ink">{{ download.title }}</span>
                            <span class="block text-xs text-mute">{{ download.type }} · {{ download.products_count }} produto(s)</span>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <template v-if="download.has_file">
                                {{ download.original_name }} <span class="text-xs text-mute">({{ formatBytes(download.size) }})</span>
                            </template>
                            <span v-else class="text-mute">Sem arquivo (aparece como "Em breve")</span>
                        </td>
                        <td class="px-4 py-3">{{ download.downloads_count }}×</td>
                        <td class="px-4 py-3"><StatusBadge :active="download.active" /></td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('admin.downloads.edit', download.id)" :aria-label="`Editar ${download.title}`"
                                        ><Pencil
                                    /></Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Excluir ${download.title}`"
                                    @click="askDelete(download)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="downloads.data.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-mute">Nenhum download encontrado.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="downloads.links" :from="downloads.from" :to="downloads.to" :total="downloads.total" />

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`O download ${toDelete?.title} e o arquivo serão apagados. Esta ação não pode ser desfeita.`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
