<script setup lang="ts">
import BlogTabs from '@/components/admin/BlogTabs.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Trash2, X } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

interface TagRow {
    id: number;
    name: string;
    slug: string;
    posts_count: number;
    url: string;
}

defineProps<{ tags: TagRow[] }>();

// Renomear direto na linha.
const editingId = ref<number | null>(null);
const form = useForm({ name: '' });

const startEdit = async (tag: TagRow) => {
    editingId.value = tag.id;
    form.name = tag.name;
    form.clearErrors();
    await nextTick();
    document.getElementById(`tag-${tag.id}`)?.focus();
};

const cancelEdit = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
};

const save = (tag: TagRow) =>
    form.put(route('admin.tags.update', tag.id), {
        preserveScroll: true,
        onSuccess: () => (editingId.value = null),
    });

const toDelete = ref<TagRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (tag: TagRow) => {
    toDelete.value = tag;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.tags.destroy', toDelete.value.id), {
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
    <Head title="Tags do blog" />

    <AdminLayout :breadcrumbs="[{ title: 'Blog', href: route('admin.posts.index') }, { title: 'Tags' }]">
        <PageHeader
            title="Blog"
            description="As tags são criadas no próprio artigo. Aqui você pode corrigir o nome ou excluir as que não usa mais."
        />

        <BlogTabs active="tags" />

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Tag</th>
                        <th scope="col" class="px-4 py-3 font-bold">Artigos</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="tag in tags" :key="tag.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <form
                                v-if="editingId === tag.id"
                                class="flex flex-wrap items-start gap-2"
                                @submit.prevent="save(tag)"
                                @keydown.esc="cancelEdit"
                            >
                                <div class="grid gap-1">
                                    <label :for="`tag-${tag.id}`" class="sr-only">Novo nome da tag {{ tag.name }}</label>
                                    <Input :id="`tag-${tag.id}`" v-model="form.name" required maxlength="60" class="w-64" />
                                    <InputError :message="form.errors.name" />
                                </div>
                                <Button type="submit" size="icon" :disabled="form.processing" aria-label="Salvar nome"><Check /></Button>
                                <Button type="button" variant="outline" size="icon" aria-label="Cancelar" @click="cancelEdit"><X /></Button>
                            </form>
                            <template v-else>
                                <span class="block font-bold text-ink">{{ tag.name }}</span>
                                <span class="block text-xs text-mute">{{ tag.url }}</span>
                            </template>
                        </td>
                        <td class="px-4 py-3">{{ tag.posts_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" :aria-label="`Renomear ${tag.name}`" @click="startEdit(tag)"><Pencil /></Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Excluir ${tag.name}`"
                                    @click="askDelete(tag)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="tags.length === 0">
                        <td colspan="3" class="px-4 py-10 text-center text-mute">Nenhuma tag ainda. Adicione tags ao editar um artigo.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`A tag ${toDelete?.name} será excluída e removida de ${toDelete?.posts_count ?? 0} artigo(s). Os artigos não são afetados.`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
