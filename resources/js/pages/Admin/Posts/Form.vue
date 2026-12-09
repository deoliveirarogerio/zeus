<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import RichEditor from '@/components/admin/RichEditor.vue';
import TagInput from '@/components/admin/TagInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { IdOption } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

interface PostData {
    id: number;
    blog_category_id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string | null;
    cover_alt: string | null;
    seo_title: string | null;
    seo_description: string | null;
    views_count: number;
    reading_time: number;
    status: string;
    published_at: string | null;
    cover: string | null;
    og_image: string | null;
    tags: string[];
    url: string;
    visible: boolean;
    author: string | null;
    updated_at: string | null;
    updated_by: string | null;
}

const props = defineProps<{
    post: PostData | null;
    categories: IdOption[];
    statuses: { value: string; label: string }[];
    tagSuggestions: string[];
}>();

const title = computed(() => (props.post ? 'Editar artigo' : 'Novo artigo'));

const form = useForm({
    _method: props.post ? 'put' : 'post',
    blog_category_id: props.post?.blog_category_id ?? props.categories[0]?.value ?? '',
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    status: props.post?.status ?? 'draft',
    published_at: props.post?.published_at ?? '',
    cover: null as File | null,
    cover_alt: props.post?.cover_alt ?? '',
    remove_cover: false,
    og_image: null as File | null,
    remove_og_image: false,
    tags: [...(props.post?.tags ?? [])],
    seo_title: props.post?.seo_title ?? '',
    seo_description: props.post?.seo_description ?? '',
});

// Pré-visualização local das imagens escolhidas.
const coverPreview = ref<string | null>(null);
const ogPreview = ref<string | null>(null);
const coverSrc = computed(() => coverPreview.value ?? (form.remove_cover ? null : (props.post?.cover ?? null)));
const ogSrc = computed(() => ogPreview.value ?? (form.remove_og_image ? null : (props.post?.og_image ?? null)));

const pick = (event: Event, field: 'cover' | 'og_image') => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form[field] = file;
    const target = field === 'cover' ? coverPreview : ogPreview;
    if (target.value) URL.revokeObjectURL(target.value);
    target.value = file ? URL.createObjectURL(file) : null;
};

onBeforeUnmount(() => [coverPreview.value, ogPreview.value].forEach((url) => url && URL.revokeObjectURL(url)));

const statusHelp = computed(
    () =>
        ({
            draft: 'Rascunho: não aparece no site.',
            scheduled: 'Agendado: entra no site sozinho na data e hora escolhidas.',
            published: 'Publicado: aparece no site. Sem data, usa o momento em que você salvar.',
        })[form.status] ?? '',
);

const submitLabel = computed(() => ({ draft: 'Salvar rascunho', scheduled: 'Agendar', published: 'Publicar' })[form.status] ?? 'Salvar');

// Envio com arquivo: sempre POST multipart (o _method informa PUT na edição).
const submit = () => {
    const url = props.post ? route('admin.posts.update', props.post.id) : route('admin.posts.store');
    form.transform((data) => ({ ...data, remove_cover: data.remove_cover ? 1 : 0, remove_og_image: data.remove_og_image ? 1 : 0 })).post(url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.cover = null;
            form.og_image = null;
            coverPreview.value = null;
            ogPreview.value = null;
        },
    });
};

const textarea = 'w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';
</script>

<template>
    <Head :title="title" />

    <AdminLayout :breadcrumbs="[{ title: 'Blog', href: route('admin.posts.index') }, { title }]">
        <PageHeader
            :title="title"
            :description="post?.updated_at ? `Última alteração em ${post.updated_at}${post.updated_by ? ` por ${post.updated_by}` : ''}.` : undefined"
        >
            <template v-if="post?.visible" #actions>
                <Button variant="outline" as-child>
                    <a :href="post.url" target="_blank" rel="noopener"><ExternalLink />Ver no site</a>
                </Button>
            </template>
        </PageHeader>

        <form class="grid gap-6 xl:grid-cols-[1fr_380px]" @submit.prevent="submit">
            <div class="min-w-0 space-y-6">
                <section class="space-y-5 border bg-white p-6">
                    <div class="grid gap-2">
                        <Label for="title">Título *</Label>
                        <Input id="title" v-model="form.title" required maxlength="255" />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="excerpt">Resumo</Label>
                        <textarea id="excerpt" v-model="form.excerpt" rows="3" maxlength="500" :class="textarea" />
                        <p class="text-xs text-mute">Aparece nos cards do blog e no topo do artigo. {{ form.excerpt.length }}/500 caracteres.</p>
                        <InputError :message="form.errors.excerpt" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="content">Conteúdo</Label>
                        <RichEditor
                            id="content"
                            v-model="form.content"
                            :invalid="!!form.errors.content"
                            :upload-url="route('admin.uploads.store')"
                            placeholder="Escreva o artigo. Use Título e Subtítulo para dividir as seções."
                        />
                        <p class="text-xs text-mute">
                            Imagens no texto: JPG, PNG ou WebP até 5 MB (convertidas para WebP).<template v-if="post">
                                Tempo de leitura atual: {{ post.reading_time }} min.</template
                            >
                        </p>
                        <InputError :message="form.errors.content" />
                    </div>
                </section>

                <section class="space-y-5 border bg-white p-6" aria-labelledby="seo-titulo">
                    <h2 id="seo-titulo" class="text-lg font-black">Buscadores e redes sociais</h2>
                    <div class="grid gap-2">
                        <Label for="slug">Endereço (slug)</Label>
                        <Input id="slug" v-model="form.slug" maxlength="255" placeholder="Gerado pelo título se ficar em branco" />
                        <p class="text-xs text-mute">
                            /blog/{{ form.slug || 'gerado-pelo-titulo' }}. Mudar o endereço de um artigo publicado quebra links antigos.
                        </p>
                        <InputError :message="form.errors.slug" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="seo_title">Título para buscadores</Label>
                        <Input id="seo_title" v-model="form.seo_title" maxlength="255" placeholder="Usa o título do artigo se ficar em branco" />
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
                            :class="textarea"
                        />
                        <p class="text-xs text-mute">{{ form.seo_description.length }} caracteres (ideal: até 160).</p>
                        <InputError :message="form.errors.seo_description" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="og_image">Imagem para redes sociais (opcional)</Label>
                        <img v-if="ogSrc" :src="ogSrc" alt="" width="300" height="158" class="aspect-[1200/630] w-72 border object-cover" />
                        <input
                            id="og_image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="text-sm"
                            @change="pick($event, 'og_image')"
                        />
                        <p class="text-xs text-mute">
                            Ideal 1200×630 px. Sem ela, a capa é recortada sozinha em 1200×630 e usada na prévia do link (WhatsApp, Facebook,
                            LinkedIn, X).
                        </p>
                        <Label v-if="post?.og_image" for="remove_og_image" class="flex items-center gap-2 font-normal">
                            <Checkbox id="remove_og_image" v-model:checked="form.remove_og_image" />
                            Remover a imagem para redes sociais
                        </Label>
                        <InputError :message="form.errors.og_image" />
                    </div>
                </section>
            </div>

            <aside class="space-y-6">
                <section class="space-y-4 border bg-white p-6">
                    <h2 class="text-lg font-black">Publicação</h2>
                    <div class="grid gap-2">
                        <Label for="status">Situação</Label>
                        <NativeSelect id="status" v-model="form.status">
                            <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                        </NativeSelect>
                        <p class="text-xs text-mute">{{ statusHelp }}</p>
                        <InputError :message="form.errors.status" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="published_at">Data de publicação{{ form.status === 'scheduled' ? ' *' : '' }}</Label>
                        <Input id="published_at" v-model="form.published_at" type="datetime-local" :required="form.status === 'scheduled'" />
                        <InputError :message="form.errors.published_at" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="blog_category_id">Categoria *</Label>
                        <NativeSelect id="blog_category_id" v-model="form.blog_category_id" required>
                            <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.blog_category_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="tags">Tags</Label>
                        <TagInput id="tags" v-model="form.tags" :suggestions="tagSuggestions" />
                        <InputError :message="form.errors.tags" />
                    </div>
                    <p v-if="post" class="text-xs text-mute">
                        {{ post.views_count }} leituras no site.<template v-if="post.author"> Autor: {{ post.author }}.</template>
                    </p>
                    <div class="flex gap-2 border-t pt-4">
                        <Button type="submit" :disabled="form.processing">{{ submitLabel }}</Button>
                        <Button variant="outline" as-child>
                            <Link :href="route('admin.posts.index')">Voltar</Link>
                        </Button>
                    </div>
                </section>

                <section class="space-y-3 border bg-white p-6">
                    <h2 class="text-lg font-black">Imagem de capa</h2>
                    <img v-if="coverSrc" :src="coverSrc" alt="" width="320" height="180" class="aspect-video w-full border object-cover" />
                    <Label for="cover" class="sr-only">Arquivo da capa</Label>
                    <input id="cover" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm" @change="pick($event, 'cover')" />
                    <p class="text-xs text-mute">
                        Obrigatória para publicar. JPG, PNG ou WebP até 5 MB, ideal 1200×675 px (mínimo 800 px de largura).
                    </p>
                    <InputError :message="form.errors.cover" />
                    <div class="grid gap-2">
                        <Label for="cover_alt">Texto alternativo da capa</Label>
                        <Input id="cover_alt" v-model="form.cover_alt" maxlength="255" placeholder="Ex.: Técnico testando uma placa na bancada" />
                        <p class="text-xs text-mute">Descreva a imagem para quem usa leitor de tela. Obrigatório para publicar.</p>
                        <InputError :message="form.errors.cover_alt" />
                    </div>
                    <Label v-if="post?.cover" for="remove_cover" class="flex items-center gap-2 font-normal">
                        <Checkbox id="remove_cover" v-model:checked="form.remove_cover" />
                        Remover a capa atual
                    </Label>
                </section>
            </aside>
        </form>
    </AdminLayout>
</template>
