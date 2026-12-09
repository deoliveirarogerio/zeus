<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    category: {
        id: number;
        name: string;
        slug: string;
        description: string | null;
        position: number;
        active: boolean;
        seo_title: string | null;
        seo_description: string | null;
    } | null;
}>();

const title = computed(() => (props.category ? 'Editar categoria do blog' : 'Nova categoria do blog'));

const form = useForm({
    name: props.category?.name ?? '',
    slug: props.category?.slug ?? '',
    description: props.category?.description ?? '',
    position: props.category?.position ?? 0,
    active: props.category?.active ?? true,
    seo_title: props.category?.seo_title ?? '',
    seo_description: props.category?.seo_description ?? '',
});

const submit = () =>
    props.category ? form.put(route('admin.post-categories.update', props.category.id)) : form.post(route('admin.post-categories.store'));

const textarea = 'w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';
</script>

<template>
    <Head :title="title" />

    <AdminLayout
        :breadcrumbs="[
            { title: 'Blog', href: route('admin.posts.index') },
            { title: 'Categorias', href: route('admin.post-categories.index') },
            { title },
        ]"
    >
        <PageHeader :title="title" />

        <form class="max-w-2xl space-y-5 border bg-white p-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input id="name" v-model="form.name" required maxlength="255" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descrição</Label>
                <textarea id="description" v-model="form.description" rows="3" maxlength="1000" :class="textarea" />
                <p class="text-xs text-mute">Aparece no topo da página da categoria no blog.</p>
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="position">Ordem</Label>
                    <Input id="position" v-model.number="form.position" type="number" min="0" />
                    <InputError :message="form.errors.position" />
                </div>
                <Label for="active" class="flex items-center gap-2 self-end pb-2 font-normal">
                    <Checkbox id="active" v-model:checked="form.active" />
                    Ativa (aparece no site)
                </Label>
            </div>

            <fieldset class="space-y-4 border-t pt-5">
                <legend class="text-sm font-bold">Buscadores (SEO)</legend>
                <div class="grid gap-2">
                    <Label for="slug">Endereço (slug)</Label>
                    <Input id="slug" v-model="form.slug" maxlength="255" placeholder="Gerado pelo nome se ficar em branco" />
                    <InputError :message="form.errors.slug" />
                </div>
                <div class="grid gap-2">
                    <Label for="seo_title">Título para buscadores</Label>
                    <Input id="seo_title" v-model="form.seo_title" maxlength="255" />
                    <InputError :message="form.errors.seo_title" />
                </div>
                <div class="grid gap-2">
                    <Label for="seo_description">Descrição para buscadores</Label>
                    <textarea id="seo_description" v-model="form.seo_description" rows="2" maxlength="320" :class="textarea" />
                    <InputError :message="form.errors.seo_description" />
                </div>
            </fieldset>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">Salvar</Button>
                <Button variant="outline" as-child>
                    <Link :href="route('admin.post-categories.index')">Cancelar</Link>
                </Button>
            </div>
        </form>
    </AdminLayout>
</template>
