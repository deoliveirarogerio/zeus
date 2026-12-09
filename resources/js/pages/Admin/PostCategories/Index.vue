<script setup lang="ts">
import BlogTabs from '@/components/admin/BlogTabs.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    active: boolean;
    position: number;
    posts_count: number;
    url: string;
}

defineProps<{ categories: CategoryRow[] }>();

const toDelete = ref<CategoryRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (category: CategoryRow) => {
    toDelete.value = category;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.post-categories.destroy', toDelete.value.id), {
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
    <Head title="Categorias do blog" />

    <AdminLayout :breadcrumbs="[{ title: 'Blog', href: route('admin.posts.index') }, { title: 'Categorias' }]">
        <PageHeader title="Blog" description="Categorias inativas somem do site junto com os seus artigos.">
            <template #actions>
                <Button as-child>
                    <Link :href="route('admin.post-categories.create')"><Plus />Nova categoria</Link>
                </Button>
            </template>
        </PageHeader>

        <BlogTabs active="categories" />

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Nome</th>
                        <th scope="col" class="px-4 py-3 font-bold">Artigos</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold sm:table-cell">Ordem</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="category in categories" :key="category.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <span class="block font-bold text-ink">{{ category.name }}</span>
                            <span class="block text-xs text-mute">{{ category.url }}</span>
                        </td>
                        <td class="px-4 py-3">{{ category.posts_count }}</td>
                        <td class="hidden px-4 py-3 sm:table-cell">{{ category.position }}</td>
                        <td class="px-4 py-3"><StatusBadge :active="category.active" active-label="Ativa" inactive-label="Inativa" /></td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('admin.post-categories.edit', category.id)" :aria-label="`Editar ${category.name}`"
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
                    <tr v-if="categories.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-mute">Nenhuma categoria cadastrada.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`A categoria ${toDelete?.name} será excluída. Só é possível excluir categorias sem artigos (inclusive os excluídos).`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
