<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { formatBytes } from '@/lib/format';
import type { IdOption, Option } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    download: {
        id: number;
        title: string;
        description: string | null;
        type: string;
        position: number;
        active: boolean;
        original_name: string | null;
        size: number | null;
        downloads_count: number;
        product_ids: number[];
    } | null;
    types: Option[];
    products: IdOption[];
    maxSizeMb: number;
}>();

const title = computed(() => (props.download ? 'Editar download' : 'Novo download'));

const form = useForm({
    _method: props.download ? 'put' : 'post',
    title: props.download?.title ?? '',
    description: props.download?.description ?? '',
    type: props.download?.type ?? props.types[0]?.value ?? '',
    position: props.download?.position ?? 0,
    active: props.download?.active ?? true,
    product_ids: [...(props.download?.product_ids ?? [])],
    file: null as File | null,
    remove_file: false,
});

// Produtos agrupados por categoria.
const groups = computed(() => {
    const map = new Map<string, IdOption[]>();
    props.products.forEach((product) => map.set(product.group ?? '', [...(map.get(product.group ?? '') ?? []), product]));
    return [...map.entries()];
});

const toggleProduct = (id: number, checked: boolean) => {
    form.product_ids = checked ? [...form.product_ids, id] : form.product_ids.filter((value) => value !== id);
};

const onFile = (event: Event) => (form.file = (event.target as HTMLInputElement).files?.[0] ?? null);

const submit = () => {
    const url = props.download ? route('admin.downloads.update', props.download.id) : route('admin.downloads.store');
    form.transform((data) => ({ ...data, active: data.active ? 1 : 0, remove_file: data.remove_file ? 1 : 0 })).post(url, { forceFormData: true });
};
</script>

<template>
    <Head :title="title" />

    <AdminLayout :breadcrumbs="[{ title: 'Downloads', href: route('admin.downloads.index') }, { title }]">
        <PageHeader :title="title" :description="download ? `Baixado ${download.downloads_count} vez(es).` : undefined" />

        <form class="max-w-2xl space-y-5 border bg-white p-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="title">Título</Label>
                <Input id="title" v-model="form.title" required maxlength="255" />
                <InputError :message="form.errors.title" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="type">Tipo</Label>
                    <NativeSelect id="type" v-model="form.type">
                        <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                    </NativeSelect>
                    <InputError :message="form.errors.type" />
                </div>
                <div class="grid gap-2">
                    <Label for="position">Ordem</Label>
                    <Input id="position" v-model.number="form.position" type="number" min="0" />
                    <InputError :message="form.errors.position" />
                </div>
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
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-2">
                <Label for="file">Arquivo</Label>
                <p v-if="download?.original_name && !form.remove_file" class="text-sm">
                    Atual: <strong>{{ download.original_name }}</strong> ({{ formatBytes(download.size) }})
                </p>
                <input id="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip" class="text-sm" @change="onFile" />
                <p class="text-xs text-mute">PDF, Word, Excel ou ZIP, até {{ maxSizeMb }} MB. Sem arquivo, o site mostra "Em breve".</p>
                <Label v-if="download?.original_name" for="remove_file" class="flex items-center gap-2 font-normal">
                    <Checkbox id="remove_file" v-model:checked="form.remove_file" />
                    Remover o arquivo atual
                </Label>
                <InputError :message="form.errors.file" />
            </div>

            <Label for="active" class="flex items-center gap-2 font-normal">
                <Checkbox id="active" v-model:checked="form.active" />
                Ativo (aparece no site)
            </Label>

            <fieldset class="space-y-3 border-t pt-5">
                <legend class="text-sm font-bold">Produtos relacionados</legend>
                <p class="text-xs text-mute">O arquivo aparece também na página de cada produto marcado.</p>
                <div v-for="[group, items] in groups" :key="group" class="space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wide text-mute">{{ group }}</p>
                    <Label
                        v-for="product in items"
                        :key="product.value"
                        :for="`product-${product.value}`"
                        class="flex items-center gap-2 font-normal"
                    >
                        <Checkbox
                            :id="`product-${product.value}`"
                            :checked="form.product_ids.includes(product.value)"
                            @update:checked="(checked: boolean) => toggleProduct(product.value, checked)"
                        />
                        {{ product.label }}
                    </Label>
                </div>
                <InputError :message="form.errors.product_ids" />
            </fieldset>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">Salvar</Button>
                <Button variant="outline" as-child>
                    <Link :href="route('admin.downloads.index')">Cancelar</Link>
                </Button>
            </div>
        </form>
    </AdminLayout>
</template>
