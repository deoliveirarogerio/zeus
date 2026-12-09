<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { IdOption, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { ExternalLink, FolderTree, Pencil, Plus, Star, Trash2 } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';

interface ProductRow {
    id: number;
    name: string;
    sku: string | null;
    category: string;
    thumb: string;
    has_image: boolean;
    active: boolean;
    featured: boolean;
    url: string;
    updated_at: string | null;
    updated_by: string | null;
}

const props = defineProps<{
    products: Paginated<ProductRow>;
    filters: { q?: string; category?: number | string; status?: string };
    categories: IdOption[];
}>();

const filters = reactive({
    q: props.filters.q ?? '',
    category: props.filters.category ? String(props.filters.category) : '',
    status: props.filters.status ?? '',
});

watchDebounced(
    filters,
    () => {
        const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
        router.get(route('admin.products.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    },
    { debounce: 300 },
);

// Seleção para ações em lote (limpa quando a página muda).
const selected = ref<number[]>([]);
watch(
    () => props.products.data,
    () => (selected.value = []),
);
const allSelected = computed(() => props.products.data.length > 0 && selected.value.length === props.products.data.length);
const toggleAll = () => (selected.value = allSelected.value ? [] : props.products.data.map((p) => p.id));

const bulkAction = ref('');
const confirmOpen = ref(false);
const processing = ref(false);
const toDelete = ref<ProductRow | null>(null);

const runBulk = (action: string) => {
    router.post(
        route('admin.products.bulk'),
        { action, ids: selected.value },
        {
            preserveScroll: true,
            onStart: () => (processing.value = true),
            onFinish: () => {
                processing.value = false;
                confirmOpen.value = false;
                bulkAction.value = '';
            },
        },
    );
};

const applyBulk = () => {
    if (!bulkAction.value || selected.value.length === 0) return;
    if (bulkAction.value === 'delete') {
        toDelete.value = null;
        confirmOpen.value = true;
        return;
    }
    runBulk(bulkAction.value);
};

const askDelete = (product: ProductRow) => {
    toDelete.value = product;
    confirmOpen.value = true;
};

const confirmDelete = () => {
    if (!toDelete.value) {
        runBulk('delete');
        return;
    }
    router.delete(route('admin.products.destroy', toDelete.value.id), {
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => {
            processing.value = false;
            confirmOpen.value = false;
        },
    });
};

const confirmText = computed(() =>
    toDelete.value
        ? `O produto ${toDelete.value.name} sai do site e da lista do painel.`
        : `${selected.value.length} produto(s) selecionado(s) saem do site e da lista do painel.`,
);
</script>

<template>
    <Head title="Produtos" />

    <AdminLayout :breadcrumbs="[{ title: 'Produtos' }]">
        <PageHeader title="Produtos" description="Catálogo do site (somente orçamento, sem preço).">
            <template #actions>
                <Button variant="outline" as-child>
                    <Link :href="route('admin.product-categories.index')"><FolderTree />Categorias</Link>
                </Button>
                <Button as-child>
                    <Link :href="route('admin.products.create')"><Plus />Novo produto</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="mb-4 grid gap-3 lg:grid-cols-[1fr_240px_200px]">
            <Input v-model="filters.q" type="search" placeholder="Buscar por nome ou código (SKU)" aria-label="Buscar produtos" />
            <NativeSelect v-model="filters.category" aria-label="Filtrar por categoria">
                <option value="">Todas as categorias</option>
                <option v-for="category in categories" :key="category.value" :value="String(category.value)">{{ category.label }}</option>
            </NativeSelect>
            <NativeSelect v-model="filters.status" aria-label="Filtrar por situação">
                <option value="">Todas as situações</option>
                <option value="active">Ativos</option>
                <option value="inactive">Inativos</option>
                <option value="featured">Em destaque na home</option>
            </NativeSelect>
        </div>

        <div v-if="selected.length" class="mb-3 flex flex-wrap items-center gap-2 border bg-brand-soft px-4 py-2 text-sm">
            <span class="font-bold">{{ selected.length }} selecionado(s)</span>
            <NativeSelect v-model="bulkAction" class="w-56 bg-white" aria-label="Ação em lote">
                <option value="">Escolha uma ação</option>
                <option value="activate">Ativar</option>
                <option value="deactivate">Desativar</option>
                <option value="feature">Destacar na home</option>
                <option value="unfeature">Tirar do destaque</option>
                <option value="delete">Excluir</option>
            </NativeSelect>
            <Button size="sm" :disabled="!bulkAction || processing" @click="applyBulk">Aplicar</Button>
        </div>

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3">
                            <input
                                type="checkbox"
                                class="size-4 accent-primary"
                                :checked="allSelected"
                                aria-label="Selecionar todos"
                                @change="toggleAll"
                            />
                        </th>
                        <th scope="col" class="px-4 py-3 font-bold">Produto</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold md:table-cell">Categoria</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold lg:table-cell">Atualizado</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="product in products.data" :key="product.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <input
                                v-model="selected"
                                type="checkbox"
                                :value="product.id"
                                class="size-4 accent-primary"
                                :aria-label="`Selecionar ${product.name}`"
                            />
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img
                                    :src="product.thumb"
                                    alt=""
                                    width="48"
                                    height="48"
                                    loading="lazy"
                                    class="size-12 shrink-0 border object-contain"
                                />
                                <div>
                                    <Link :href="route('admin.products.edit', product.id)" class="font-bold text-ink hover:underline">{{
                                        product.name
                                    }}</Link>
                                    <span class="block text-xs text-mute">
                                        {{ product.sku ?? 'Sem código' }}<template v-if="!product.has_image"> · sem foto</template>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">{{ product.category }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <StatusBadge :active="product.active" />
                                <span
                                    v-if="product.featured"
                                    class="inline-flex items-center gap-1 bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-800"
                                >
                                    <Star class="size-3" aria-hidden="true" />Destaque
                                </span>
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 text-mute lg:table-cell">
                            {{ product.updated_at }}
                            <span v-if="product.updated_by" class="block text-xs">por {{ product.updated_by }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button v-if="product.active" variant="ghost" size="icon" as-child>
                                    <a :href="product.url" target="_blank" rel="noopener" :aria-label="`Ver ${product.name} no site`"
                                        ><ExternalLink
                                    /></a>
                                </Button>
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('admin.products.edit', product.id)" :aria-label="`Editar ${product.name}`"><Pencil /></Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Excluir ${product.name}`"
                                    @click="askDelete(product)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="products.data.length === 0">
                        <td colspan="6" class="px-4 py-10 text-center text-mute">Nenhum produto encontrado.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="products.links" :from="products.from" :to="products.to" :total="products.total" />

        <ConfirmDialog v-model:open="confirmOpen" :processing="processing" :description="confirmText" @confirm="confirmDelete" />
    </AdminLayout>
</template>
