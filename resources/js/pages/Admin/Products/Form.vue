<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import ProductImages from '@/components/admin/ProductImages.vue';
import RichEditor from '@/components/admin/RichEditor.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { IdOption } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ExternalLink, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface ProductData {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    sku: string | null;
    summary: string | null;
    description: string | null;
    featured: boolean;
    active: boolean;
    position: number;
    seo_title: string | null;
    seo_description: string | null;
    views_count: number;
    url: string;
    specs: { name: string; value: string }[];
    images: { id: number; thumb: string; alt: string | null }[];
    downloads: { id: number; title: string }[];
    updated_at: string | null;
    updated_by: string | null;
}

const props = defineProps<{
    product: ProductData | null;
    categories: IdOption[];
}>();

const title = computed(() => (props.product ? 'Editar produto' : 'Novo produto'));

const form = useForm({
    category_id: props.product?.category_id ?? props.categories[0]?.value ?? '',
    name: props.product?.name ?? '',
    slug: props.product?.slug ?? '',
    sku: props.product?.sku ?? '',
    summary: props.product?.summary ?? '',
    description: props.product?.description ?? '',
    featured: props.product?.featured ?? false,
    active: props.product?.active ?? true,
    position: props.product?.position ?? 0,
    seo_title: props.product?.seo_title ?? '',
    seo_description: props.product?.seo_description ?? '',
    specs: props.product?.specs.map((spec) => ({ ...spec })) ?? [{ name: '', value: '' }],
});

const errors = computed(() => form.errors as Record<string, string | undefined>);

const addSpec = () => form.specs.push({ name: '', value: '' });
const removeSpec = (index: number) => form.specs.splice(index, 1);
const moveSpec = (index: number, direction: -1 | 1) => {
    const target = index + direction;
    [form.specs[index], form.specs[target]] = [form.specs[target], form.specs[index]];
};

const submit = () => {
    if (props.product) {
        form.put(route('admin.products.update', props.product.id), { preserveScroll: true });
    } else {
        form.post(route('admin.products.store'));
    }
};
</script>

<template>
    <Head :title="title" />

    <AdminLayout :breadcrumbs="[{ title: 'Produtos', href: route('admin.products.index') }, { title }]">
        <PageHeader
            :title="title"
            :description="
                product?.updated_at
                    ? `Última alteração em ${product.updated_at}${product.updated_by ? ` por ${product.updated_by}` : ''}.`
                    : undefined
            "
        >
            <template v-if="product?.active" #actions>
                <Button variant="outline" as-child>
                    <a :href="product.url" target="_blank" rel="noopener"><ExternalLink />Ver no site</a>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
            <form id="product-form" class="space-y-6" @submit.prevent="submit">
                <section class="space-y-5 border bg-white p-6">
                    <div class="grid gap-2">
                        <Label for="name">Nome</Label>
                        <Input id="name" v-model="form.name" required maxlength="255" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="category_id">Categoria</Label>
                            <NativeSelect id="category_id" v-model="form.category_id" required>
                                <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                            </NativeSelect>
                            <InputError :message="form.errors.category_id" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="sku">Código (SKU)</Label>
                            <Input id="sku" v-model="form.sku" maxlength="60" placeholder="Ex.: IPDS 20A" />
                            <InputError :message="form.errors.sku" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="summary">Resumo</Label>
                        <textarea
                            id="summary"
                            v-model="form.summary"
                            rows="3"
                            maxlength="500"
                            class="w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <p class="text-xs text-mute">Aparece no topo da página do produto e nos resultados de busca. Até 500 caracteres.</p>
                        <InputError :message="form.errors.summary" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="description">Descrição</Label>
                        <RichEditor
                            id="description"
                            v-model="form.description"
                            :invalid="!!form.errors.description"
                            :upload-url="route('admin.uploads.store')"
                            placeholder="Funções, opcionais e aplicações do produto…"
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                </section>

                <section class="space-y-4 border bg-white p-6" aria-labelledby="ficha-titulo">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 id="ficha-titulo" class="text-lg font-black">Ficha técnica</h2>
                            <p class="text-sm text-mute">Linhas vazias são ignoradas.</p>
                        </div>
                        <Button type="button" variant="outline" size="sm" @click="addSpec"><Plus />Adicionar linha</Button>
                    </div>

                    <div
                        v-for="(spec, index) in form.specs"
                        :key="index"
                        class="grid gap-2 border-b pb-4 last:border-0 sm:grid-cols-[1fr_1.5fr_auto]"
                    >
                        <div>
                            <Label :for="`spec-name-${index}`" class="sr-only">Nome do item {{ index + 1 }}</Label>
                            <Input :id="`spec-name-${index}`" v-model="spec.name" placeholder="Ex.: Altura dos dígitos" maxlength="255" />
                            <InputError :message="errors[`specs.${index}.name`]" />
                        </div>
                        <div>
                            <Label :for="`spec-value-${index}`" class="sr-only">Valor do item {{ index + 1 }}</Label>
                            <Input :id="`spec-value-${index}`" v-model="spec.value" placeholder="Ex.: 20 mm" maxlength="500" />
                            <InputError :message="errors[`specs.${index}.value`]" />
                        </div>
                        <div class="flex gap-1">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="index === 0"
                                aria-label="Mover para cima"
                                @click="moveSpec(index, -1)"
                            >
                                <ArrowUp />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="index === form.specs.length - 1"
                                aria-label="Mover para baixo"
                                @click="moveSpec(index, 1)"
                            >
                                <ArrowDown />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="text-destructive hover:text-destructive"
                                aria-label="Remover linha"
                                @click="removeSpec(index)"
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    </div>
                    <InputError :message="form.errors.specs" />
                </section>

                <section class="space-y-5 border bg-white p-6" aria-labelledby="seo-titulo">
                    <h2 id="seo-titulo" class="text-lg font-black">Buscadores (SEO)</h2>
                    <div class="grid gap-2">
                        <Label for="slug">Endereço (slug)</Label>
                        <Input id="slug" v-model="form.slug" maxlength="255" placeholder="Gerado pelo nome se ficar em branco" />
                        <p class="text-xs text-mute">Mudar o endereço de um produto já publicado quebra links antigos.</p>
                        <InputError :message="form.errors.slug" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="seo_title">Título para buscadores</Label>
                        <Input id="seo_title" v-model="form.seo_title" maxlength="255" placeholder="Usa o nome do produto se ficar em branco" />
                        <p class="text-xs text-mute">{{ form.seo_title.length }} caracteres (ideal: até 60).</p>
                        <InputError :message="form.errors.seo_title" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="seo_description">Descrição para buscadores</Label>
                        <textarea
                            id="seo_description"
                            v-model="form.seo_description"
                            rows="2"
                            maxlength="320"
                            placeholder="Usa o resumo se ficar em branco"
                            class="w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <p class="text-xs text-mute">{{ form.seo_description.length }} caracteres (ideal: até 160).</p>
                        <InputError :message="form.errors.seo_description" />
                    </div>
                </section>
            </form>

            <aside class="space-y-6">
                <section class="space-y-4 border bg-white p-6">
                    <h2 class="text-lg font-black">Publicação</h2>
                    <Label for="active" class="flex items-center gap-2 font-normal">
                        <Checkbox id="active" v-model:checked="form.active" />
                        Ativo (aparece no site)
                    </Label>
                    <Label for="featured" class="flex items-center gap-2 font-normal">
                        <Checkbox id="featured" v-model:checked="form.featured" />
                        Destaque na home
                    </Label>
                    <div class="grid gap-2">
                        <Label for="position">Ordem</Label>
                        <Input id="position" v-model.number="form.position" type="number" min="0" class="w-28" />
                        <p class="text-xs text-mute">Menor número aparece primeiro.</p>
                        <InputError :message="form.errors.position" />
                    </div>
                    <p v-if="product" class="text-xs text-mute">{{ product.views_count }} visualizações no site.</p>
                    <div class="flex gap-2 border-t pt-4">
                        <Button type="submit" form="product-form" :disabled="form.processing">Salvar</Button>
                        <Button variant="outline" as-child>
                            <Link :href="route('admin.products.index')">Voltar</Link>
                        </Button>
                    </div>
                </section>

                <ProductImages v-if="product" :product-id="product.id" :images="product.images" />
                <p v-else class="border border-dashed bg-white p-6 text-sm text-mute">Salve o produto para enviar as fotos.</p>

                <section v-if="product" class="space-y-2 border bg-white p-6">
                    <h2 class="text-lg font-black">Downloads vinculados</h2>
                    <ul v-if="product.downloads.length" class="list-disc pl-5 text-sm">
                        <li v-for="file in product.downloads" :key="file.id">{{ file.title }}</li>
                    </ul>
                    <p v-else class="text-sm text-mute">Nenhum.</p>
                    <p class="text-xs text-mute">Manuais e catálogos são vinculados aos produtos no módulo Downloads.</p>
                </section>
            </aside>
        </div>
    </AdminLayout>
</template>
