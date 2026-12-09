<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { IdOption } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    category: {
        id: number;
        parent_id: number | null;
        name: string;
        slug: string;
        description: string | null;
        position: number;
        active: boolean;
        seo_title: string | null;
        seo_description: string | null;
        image: string | null;
        has_children: boolean;
    } | null;
    parents: IdOption[];
}>();

const title = computed(() => (props.category ? 'Editar categoria' : 'Nova categoria'));

const form = useForm({
    _method: props.category ? 'put' : 'post',
    parent_id: props.category?.parent_id ?? ('' as number | ''),
    name: props.category?.name ?? '',
    slug: props.category?.slug ?? '',
    description: props.category?.description ?? '',
    position: props.category?.position ?? 0,
    active: props.category?.active ?? true,
    seo_title: props.category?.seo_title ?? '',
    seo_description: props.category?.seo_description ?? '',
    image: null as File | null,
    remove_image: false,
});

// Envio com arquivo: sempre POST multipart (o _method informa PUT na edição).
const submit = () => {
    const url = props.category ? route('admin.product-categories.update', props.category.id) : route('admin.product-categories.store');
    form.transform((data) => ({ ...data, active: data.active ? 1 : 0, remove_image: data.remove_image ? 1 : 0 })).post(url, { forceFormData: true });
};

const onFile = (event: Event) => (form.image = (event.target as HTMLInputElement).files?.[0] ?? null);
</script>

<template>
    <Head :title="title" />

    <AdminLayout
        :breadcrumbs="[
            { title: 'Produtos', href: route('admin.products.index') },
            { title: 'Categorias', href: route('admin.product-categories.index') },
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
                <Label for="parent_id">Categoria-mãe</Label>
                <NativeSelect id="parent_id" v-model="form.parent_id" :disabled="category?.has_children">
                    <option value="">Nenhuma (categoria principal)</option>
                    <option v-for="parent in parents" :key="parent.value" :value="parent.value">{{ parent.label }}</option>
                </NativeSelect>
                <p v-if="category?.has_children" class="text-xs text-mute">Esta categoria tem subcategorias, por isso continua como principal.</p>
                <InputError :message="form.errors.parent_id" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descrição</Label>
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    maxlength="1000"
                    class="w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                />
                <p class="text-xs text-mute">Aparece no banner da página da categoria.</p>
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-2">
                <Label for="image">Imagem (opcional)</Label>
                <img
                    v-if="category?.image && !form.remove_image"
                    :src="category.image"
                    alt=""
                    width="160"
                    height="160"
                    class="size-40 border object-cover"
                />
                <input id="image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" @change="onFile" />
                <Label v-if="category?.image" for="remove_image" class="flex items-center gap-2 font-normal">
                    <Checkbox id="remove_image" v-model:checked="form.remove_image" />
                    Remover a imagem atual
                </Label>
                <InputError :message="form.errors.image" />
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
                    <textarea
                        id="seo_description"
                        v-model="form.seo_description"
                        rows="2"
                        maxlength="320"
                        class="w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                    />
                    <InputError :message="form.errors.seo_description" />
                </div>
            </fieldset>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">Salvar</Button>
                <Button variant="outline" as-child>
                    <Link :href="route('admin.product-categories.index')">Cancelar</Link>
                </Button>
            </div>
        </form>
    </AdminLayout>
</template>
