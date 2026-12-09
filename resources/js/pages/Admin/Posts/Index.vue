<script setup lang="ts">
import BlogTabs from '@/components/admin/BlogTabs.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import PostStatusBadge from '@/components/admin/PostStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { IdOption, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { ExternalLink, ImageOff, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface PostRow {
    id: number;
    title: string;
    category: string;
    thumb: string | null;
    status: string;
    status_label: string;
    published_at: string | null;
    author: string | null;
    views: number;
    url: string;
    visible: boolean;
}

const props = defineProps<{
    posts: Paginated<PostRow>;
    filters: { q?: string; category?: number | string; status?: string };
    categories: IdOption[];
    statuses: { value: string; label: string }[];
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
        router.get(route('admin.posts.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    },
    { debounce: 300 },
);

const toDelete = ref<PostRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (post: PostRow) => {
    toDelete.value = post;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.posts.destroy', toDelete.value.id), {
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
    <Head title="Blog" />

    <AdminLayout :breadcrumbs="[{ title: 'Blog' }]">
        <PageHeader title="Blog" description="Artigos publicados, agendados e rascunhos. Só aparecem no site os publicados com data já alcançada.">
            <template #actions>
                <Button as-child>
                    <Link :href="route('admin.posts.create')"><Plus />Novo artigo</Link>
                </Button>
            </template>
        </PageHeader>

        <BlogTabs active="posts" />

        <div class="mb-4 grid gap-3 lg:grid-cols-[1fr_220px_200px]">
            <Input v-model="filters.q" type="search" placeholder="Buscar por título ou resumo" aria-label="Buscar artigos" />
            <NativeSelect v-model="filters.category" aria-label="Filtrar por categoria">
                <option value="">Todas as categorias</option>
                <option v-for="category in categories" :key="category.value" :value="String(category.value)">{{ category.label }}</option>
            </NativeSelect>
            <NativeSelect v-model="filters.status" aria-label="Filtrar por situação">
                <option value="">Todas as situações</option>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </NativeSelect>
        </div>

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Artigo</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold md:table-cell">Categoria</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold lg:table-cell">Leituras</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="post in posts.data" :key="post.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="post.thumb"
                                    :src="post.thumb"
                                    alt=""
                                    width="96"
                                    height="54"
                                    class="aspect-video w-24 shrink-0 border object-cover"
                                />
                                <span v-else class="grid aspect-video w-24 shrink-0 place-items-center border bg-muted text-mute" title="Sem capa">
                                    <ImageOff class="size-5" aria-hidden="true" /><span class="sr-only">Sem capa</span>
                                </span>
                                <div class="min-w-0">
                                    <Link :href="route('admin.posts.edit', post.id)" class="block font-bold text-ink hover:underline">{{
                                        post.title
                                    }}</Link>
                                    <span class="block text-xs text-mute">
                                        {{ post.published_at ?? 'Sem data' }}<template v-if="post.author"> · {{ post.author }}</template>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">{{ post.category }}</td>
                        <td class="px-4 py-3"><PostStatusBadge :status="post.status" :label="post.status_label" :visible="post.visible" /></td>
                        <td class="hidden px-4 py-3 lg:table-cell">{{ post.views }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button v-if="post.visible" variant="ghost" size="icon" as-child>
                                    <a :href="post.url" target="_blank" rel="noopener" :aria-label="`Ver ${post.title} no site (abre em nova aba)`"
                                        ><ExternalLink
                                    /></a>
                                </Button>
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('admin.posts.edit', post.id)" :aria-label="`Editar ${post.title}`"><Pencil /></Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Excluir ${post.title}`"
                                    @click="askDelete(post)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="posts.data.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-mute">Nenhum artigo encontrado.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="posts.links" :from="posts.from" :to="posts.to" :total="posts.total" />

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`O artigo ${toDelete?.title} sai do site. Ele fica na lixeira do banco e pode ser recuperado pelo suporte.`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
