<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CornerDownRight, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    active: boolean;
    position: number;
    products_count: number;
    thumb: string | null;
}

const props = defineProps<{ categories: (CategoryRow & { children: CategoryRow[] })[] }>();

// Lista plana: categoria principal seguida das subcategorias.
const rows = computed(() => props.categories.flatMap((root) => [{ ...root, level: 0 }, ...root.children.map((child) => ({ ...child, level: 1 }))]));

const toDelete = ref<CategoryRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (category: CategoryRow) => {
    toDelete.value = category;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.product-categories.destroy', toDelete.value.id), {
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
    <Head title="Categorias de produtos" />

    <AdminLayout :breadcrumbs="[{ title: 'Produtos', href: route('admin.products.index') }, { title: 'Categorias' }]">
        <PageHeader
            title="Categorias de produtos"
            description="Até 2 níveis: categoria e subcategoria. Categorias inativas somem do site com os seus produtos."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="route('admin.product-categories.create')"><Plus />Nova categoria</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Nome</th>
                        <th scope="col" class="px-4 py-3 font-bold">Produtos</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold sm:table-cell">Ordem</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="category in rows" :key="category.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <div :class="['flex items-center gap-2', category.level ? 'pl-6' : '']">
                                <CornerDownRight v-if="category.level" class="size-4 text-mute" aria-hidden="true" />
                                <div>
                                    <span class="block font-bold text-ink">{{ category.name }}</span>
                                    <span class="block text-xs text-mute">/produtos/{{ category.slug }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ category.products_count }}</td>
                        <td class="hidden px-4 py-3 sm:table-cell">{{ category.position }}</td>
                        <td class="px-4 py-3"><StatusBadge :active="category.active" active-label="Ativa" inactive-label="Inativa" /></td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('admin.product-categories.edit', category.id)" :aria-label="`Editar ${category.name}`"
                                        ><Pencil
                                    /></Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Excluir ${category.name}`"
                                    @click="askDelete(category)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="rows.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-mute">Nenhuma categoria cadastrada.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`A categoria ${toDelete?.name} será excluída. Só é possível excluir categorias sem produtos e sem subcategorias.`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
