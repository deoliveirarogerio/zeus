<script setup lang="ts">
import ImageField from '@/components/admin/ImageField.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { companyPhoto, darkBannerPhotos } from '@/lib/media';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';

interface Content {
    seo: { title: string; description: string | null };
    features: { enabled: boolean; eyebrow: string | null; title: string; items: { icon: string; title: string; text: string }[] };
    about: {
        enabled: boolean;
        title: string;
        paragraphs: string[];
        founded_year: number;
        counter_value: string | null;
        counter_label: string | null;
        button_label: string | null;
        button_url: string | null;
        image_alt: string | null;
    };
    cta: { enabled: boolean; text: string; button_label: string; button_url: string };
    products: { enabled: boolean; eyebrow: string | null; title: string; limit: number };
    banner: {
        enabled: boolean;
        eyebrow: string | null;
        title: string;
        text: string | null;
        button_label: string | null;
        button_url: string | null;
        thumb1_alt: string | null;
        thumb2_alt: string | null;
    };
    blog: { enabled: boolean; eyebrow: string | null; title: string; limit: number };
}

const props = defineProps<{
    content: Content;
    images: Record<'about.image' | 'banner.background' | 'banner.thumb1' | 'banner.thumb2', string | null>;
    icons: { value: string; label: string }[];
    updated: { at: string | null; by: string | null } | null;
}>();

// Sempre 3 caixas de parágrafo; as vazias são descartadas ao salvar.
const paragraphs = [...props.content.about.paragraphs, '', '', ''].slice(0, 3);

const form = useForm({
    _method: 'put',
    seo: { ...props.content.seo },
    features: { ...props.content.features, items: props.content.features.items.map((item) => ({ ...item })) },
    about: { ...props.content.about, paragraphs },
    cta: { ...props.content.cta },
    products: { ...props.content.products },
    banner: { ...props.content.banner },
    blog: { ...props.content.blog },
    about_image: null as File | null,
    remove_about_image: false,
    banner_background: null as File | null,
    remove_banner_background: false,
    banner_thumb1: null as File | null,
    remove_banner_thumb1: false,
    banner_thumb2: null as File | null,
    remove_banner_thumb2: false,
});

/** Erros com chave aninhada (ex.: features.items.0.title). */
const err = (key: string) => (form.errors as Record<string, string | undefined>)[key];

// Campos de imagem, para limpar as prévias depois de salvar.
const imageFields = new Set<{ clear: () => void }>();
const track = (el: unknown) => {
    if (el) imageFields.add(el as { clear: () => void });
};

const submit = () =>
    form.post(route('admin.home.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.about_image = null;
            form.banner_background = null;
            form.banner_thumb1 = null;
            form.banner_thumb2 = null;
            form.remove_about_image = false;
            form.remove_banner_background = false;
            form.remove_banner_thumb1 = false;
            form.remove_banner_thumb2 = false;
            imageFields.forEach((field) => field.clear());
        },
    });

const sections = [
    { id: 'secao-seo', label: 'Buscadores' },
    { id: 'secao-diferenciais', label: 'Diferenciais' },
    { id: 'secao-empresa', label: 'A empresa' },
    { id: 'secao-chamada', label: 'Chamada' },
    { id: 'secao-produtos', label: 'Produtos' },
    { id: 'secao-banner', label: 'Faixa escura' },
    { id: 'secao-blog', label: 'Blog' },
];

const textarea = 'w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';
const card = 'scroll-mt-6 space-y-5 border bg-white p-6';
const linkHint = 'Caminho do site (ex.: /produtos) ou endereço completo com https://.';
</script>

<template>
    <Head title="Página inicial" />

    <AdminLayout :breadcrumbs="[{ title: 'Página inicial' }]">
        <PageHeader
            title="Página inicial"
            :description="
                updated?.at
                    ? `Textos, fotos e seções da home. Última alteração em ${updated.at}${updated.by ? ` por ${updated.by}` : ''}.`
                    : 'Textos, fotos e seções da home. Os slides do topo ficam no menu Slides.'
            "
        >
            <template #actions>
                <Button variant="outline" as-child>
                    <a href="/" target="_blank" rel="noopener"><ExternalLink />Ver no site</a>
                </Button>
            </template>
        </PageHeader>

        <nav aria-label="Seções da página inicial" class="mb-6 flex flex-wrap gap-2 text-sm">
            <a
                v-for="section in sections"
                :key="section.id"
                :href="`#${section.id}`"
                class="border bg-white px-3 py-1.5 font-bold text-ink hover:border-primary hover:text-primary"
            >
                {{ section.label }}
            </a>
            <Link :href="route('admin.slides.index')" class="border bg-white px-3 py-1.5 font-bold text-mute hover:border-primary hover:text-primary">
                Slides do topo →
            </Link>
        </nav>

        <form class="max-w-4xl space-y-6 pb-24" @submit.prevent="submit">
            <section :id="sections[0].id" :class="card" aria-labelledby="t-seo">
                <h2 id="t-seo" class="text-lg font-black">Buscadores (Google)</h2>
                <div class="grid gap-2">
                    <Label for="seo-title">Título da página *</Label>
                    <Input id="seo-title" v-model="form.seo.title" required maxlength="70" />
                    <p class="text-xs text-mute">
                        {{ form.seo.title.length }}/70. Aparece na aba do navegador e no resultado do Google, seguido do nome da empresa.
                    </p>
                    <InputError :message="err('seo.title')" />
                </div>
                <div class="grid gap-2">
                    <Label for="seo-description">Descrição</Label>
                    <textarea id="seo-description" v-model="form.seo.description" rows="2" maxlength="160" :class="textarea" />
                    <p class="text-xs text-mute">{{ (form.seo.description ?? '').length }}/160. Resumo exibido abaixo do título no Google.</p>
                    <InputError :message="err('seo.description')" />
                </div>
            </section>

            <section :id="sections[1].id" :class="card" aria-labelledby="t-features">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-features" class="text-lg font-black">Faixa azul de diferenciais</h2>
                    <Label for="features-enabled" class="flex items-center gap-2 font-normal">
                        <Checkbox id="features-enabled" v-model:checked="form.features.enabled" /> Mostrar na home
                    </Label>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="features-eyebrow">Chamada (acima do título)</Label>
                        <Input id="features-eyebrow" v-model="form.features.eyebrow" maxlength="120" />
                        <InputError :message="err('features.eyebrow')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="features-title">Título *</Label>
                        <Input id="features-title" v-model="form.features.title" required maxlength="120" />
                        <InputError :message="err('features.title')" />
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <fieldset v-for="(item, index) in form.features.items" :key="index" class="space-y-3 border p-4">
                        <legend class="px-1 text-sm font-bold">Card {{ index + 1 }}</legend>
                        <div class="grid gap-2">
                            <Label :for="`feature-${index}-title`">Título *</Label>
                            <Input :id="`feature-${index}-title`" v-model="item.title" required maxlength="60" />
                            <InputError :message="err(`features.items.${index}.title`)" />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`feature-${index}-icon`">Ícone</Label>
                            <NativeSelect :id="`feature-${index}-icon`" v-model="item.icon">
                                <option v-for="icon in icons" :key="icon.value" :value="icon.value">{{ icon.label }}</option>
                            </NativeSelect>
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`feature-${index}-text`">Texto *</Label>
                            <textarea :id="`feature-${index}-text`" v-model="item.text" rows="3" required maxlength="200" :class="textarea" />
                            <InputError :message="err(`features.items.${index}.text`)" />
                        </div>
                    </fieldset>
                </div>
            </section>

            <section :id="sections[2].id" :class="card" aria-labelledby="t-about">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-about" class="text-lg font-black">A empresa</h2>
                    <Label for="about-enabled" class="flex items-center gap-2 font-normal">
                        <Checkbox id="about-enabled" v-model:checked="form.about.enabled" /> Mostrar na home
                    </Label>
                </div>
                <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <div class="space-y-5">
                        <div class="grid gap-2">
                            <Label for="about-title">Título *</Label>
                            <Input id="about-title" v-model="form.about.title" required maxlength="120" />
                            <InputError :message="err('about.title')" />
                        </div>
                        <div v-for="(_, index) in form.about.paragraphs" :key="index" class="grid gap-2">
                            <Label :for="`about-p-${index}`">Parágrafo {{ index + 1 }}{{ index === 0 ? ' *' : ' (opcional)' }}</Label>
                            <textarea :id="`about-p-${index}`" v-model="form.about.paragraphs[index]" rows="3" maxlength="700" :class="textarea" />
                            <InputError :message="err(`about.paragraphs.${index}`)" />
                        </div>
                        <InputError :message="err('about.paragraphs')" />
                        <div class="grid gap-5 sm:grid-cols-3">
                            <div class="grid gap-2">
                                <Label for="about-year">Ano de fundação *</Label>
                                <Input id="about-year" v-model.number="form.about.founded_year" type="number" min="1900" required />
                                <p class="text-xs text-mute">Calcula o selo "anos de experiência".</p>
                                <InputError :message="err('about.founded_year')" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="about-counter">Número de destaque</Label>
                                <Input id="about-counter" v-model="form.about.counter_value" maxlength="20" placeholder="Ex.: 17 mil+" />
                                <InputError :message="err('about.counter_value')" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="about-counter-label">Legenda do número</Label>
                                <Input id="about-counter-label" v-model="form.about.counter_label" maxlength="60" />
                                <InputError :message="err('about.counter_label')" />
                            </div>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="about-button">Texto do botão</Label>
                                <Input id="about-button" v-model="form.about.button_label" maxlength="40" />
                                <InputError :message="err('about.button_label')" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="about-url">Link do botão</Label>
                                <Input id="about-url" v-model="form.about.button_url" maxlength="500" />
                                <p class="text-xs text-mute">{{ linkHint }}</p>
                                <InputError :message="err('about.button_url')" />
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <ImageField
                            id="about-image"
                            :ref="track"
                            v-model="form.about_image"
                            v-model:remove="form.remove_about_image"
                            label="Foto"
                            hint="JPG, PNG ou WebP até 5 MB, mínimo 800 px de largura. Ideal 1536×1024 (3:2)."
                            :current="images['about.image']"
                            :fallback="companyPhoto.src"
                            :error="form.errors.about_image"
                        />
                        <div class="grid gap-2">
                            <Label for="about-image-alt">Texto alternativo da foto</Label>
                            <Input id="about-image-alt" v-model="form.about.image_alt" maxlength="255" />
                            <p class="text-xs text-mute">Descreva a foto para quem usa leitor de tela.</p>
                            <InputError :message="err('about.image_alt')" />
                        </div>
                    </div>
                </div>
            </section>

            <section :id="sections[3].id" :class="card" aria-labelledby="t-cta">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-cta" class="text-lg font-black">Barra de chamada para orçamento</h2>
                    <Label for="cta-enabled" class="flex items-center gap-2 font-normal">
                        <Checkbox id="cta-enabled" v-model:checked="form.cta.enabled" /> Mostrar na home
                    </Label>
                </div>
                <div class="grid gap-5 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="cta-text">Frase *</Label>
                        <Input id="cta-text" v-model="form.cta.text" required maxlength="120" />
                        <InputError :message="err('cta.text')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="cta-button">Texto do botão *</Label>
                        <Input id="cta-button" v-model="form.cta.button_label" required maxlength="40" />
                        <InputError :message="err('cta.button_label')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="cta-url">Link do botão *</Label>
                        <Input id="cta-url" v-model="form.cta.button_url" required maxlength="500" />
                        <InputError :message="err('cta.button_url')" />
                    </div>
                </div>
            </section>

            <section :id="sections[4].id" :class="card" aria-labelledby="t-products">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-products" class="text-lg font-black">Produtos em destaque</h2>
                    <Label for="products-enabled" class="flex items-center gap-2 font-normal">
                        <Checkbox id="products-enabled" v-model:checked="form.products.enabled" /> Mostrar na home
                    </Label>
                </div>
                <p class="text-sm text-mute">
                    Mostra os produtos marcados como "Destaque" no cadastro de
                    <Link :href="route('admin.products.index')" class="font-bold text-primary underline">Produtos</Link>, na ordem definida lá.
                </p>
                <div class="grid gap-5 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="products-eyebrow">Chamada</Label>
                        <Input id="products-eyebrow" v-model="form.products.eyebrow" maxlength="60" />
                        <InputError :message="err('products.eyebrow')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="products-title">Título *</Label>
                        <Input id="products-title" v-model="form.products.title" required maxlength="120" />
                        <InputError :message="err('products.title')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="products-limit">Quantidade</Label>
                        <NativeSelect id="products-limit" v-model.number="form.products.limit">
                            <option :value="4">4 produtos (1 linha)</option>
                            <option :value="8">8 produtos (2 linhas)</option>
                        </NativeSelect>
                    </div>
                </div>
            </section>

            <section :id="sections[5].id" :class="card" aria-labelledby="t-banner">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-banner" class="text-lg font-black">Faixa escura com foto</h2>
                    <Label for="banner-enabled" class="flex items-center gap-2 font-normal">
                        <Checkbox id="banner-enabled" v-model:checked="form.banner.enabled" /> Mostrar na home
                    </Label>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="banner-eyebrow">Chamada</Label>
                        <Input id="banner-eyebrow" v-model="form.banner.eyebrow" maxlength="60" />
                        <InputError :message="err('banner.eyebrow')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="banner-title">Título *</Label>
                        <Input id="banner-title" v-model="form.banner.title" required maxlength="120" />
                        <InputError :message="err('banner.title')" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="banner-text">Texto</Label>
                    <textarea id="banner-text" v-model="form.banner.text" rows="3" maxlength="400" :class="textarea" />
                    <InputError :message="err('banner.text')" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="banner-button">Texto do botão</Label>
                        <Input id="banner-button" v-model="form.banner.button_label" maxlength="40" />
                        <InputError :message="err('banner.button_label')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="banner-url">Link do botão</Label>
                        <Input id="banner-url" v-model="form.banner.button_url" maxlength="500" />
                        <p class="text-xs text-mute">{{ linkHint }}</p>
                        <InputError :message="err('banner.button_url')" />
                    </div>
                </div>
                <div class="grid gap-6 md:grid-cols-3">
                    <ImageField
                        id="banner-background"
                        :ref="track"
                        v-model="form.banner_background"
                        v-model:remove="form.remove_banner_background"
                        label="Imagem de fundo"
                        hint="Mínimo 1280 px de largura, ideal 1920×860. Fica escurecida atrás do texto (decorativa)."
                        :current="images['banner.background']"
                        :fallback="darkBannerPhotos.background.src"
                        :error="form.errors.banner_background"
                        preview-class="aspect-[1920/860] w-full"
                    />
                    <div class="space-y-3">
                        <ImageField
                            id="banner-thumb1"
                            :ref="track"
                            v-model="form.banner_thumb1"
                            v-model:remove="form.remove_banner_thumb1"
                            label="Miniatura 1"
                            hint="Mínimo 320 px de largura (exibida em 160×96)."
                            :current="images['banner.thumb1']"
                            :fallback="darkBannerPhotos.thumbs[0].src"
                            :error="form.errors.banner_thumb1"
                            preview-class="h-24 w-40"
                        />
                        <div class="grid gap-2">
                            <Label for="banner-thumb1-alt">Texto alternativo</Label>
                            <Input id="banner-thumb1-alt" v-model="form.banner.thumb1_alt" maxlength="255" />
                            <InputError :message="err('banner.thumb1_alt')" />
                        </div>
                    </div>
                    <div class="space-y-3">
                        <ImageField
                            id="banner-thumb2"
                            :ref="track"
                            v-model="form.banner_thumb2"
                            v-model:remove="form.remove_banner_thumb2"
                            label="Miniatura 2"
                            hint="Mínimo 320 px de largura (exibida em 96×96)."
                            :current="images['banner.thumb2']"
                            :fallback="darkBannerPhotos.thumbs[1].src"
                            :error="form.errors.banner_thumb2"
                            preview-class="size-24"
                        />
                        <div class="grid gap-2">
                            <Label for="banner-thumb2-alt">Texto alternativo</Label>
                            <Input id="banner-thumb2-alt" v-model="form.banner.thumb2_alt" maxlength="255" />
                            <InputError :message="err('banner.thumb2_alt')" />
                        </div>
                    </div>
                </div>
            </section>

            <section :id="sections[6].id" :class="card" aria-labelledby="t-blog">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="t-blog" class="text-lg font-black">Últimos artigos do blog</h2>
                    <Label for="blog-enabled" class="flex items-center gap-2 font-normal">
                        <Checkbox id="blog-enabled" v-model:checked="form.blog.enabled" /> Mostrar na home
                    </Label>
                </div>
                <div class="grid gap-5 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="blog-eyebrow">Chamada</Label>
                        <Input id="blog-eyebrow" v-model="form.blog.eyebrow" maxlength="60" />
                        <InputError :message="err('blog.eyebrow')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="blog-title">Título *</Label>
                        <Input id="blog-title" v-model="form.blog.title" required maxlength="120" />
                        <InputError :message="err('blog.title')" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="blog-limit">Quantidade</Label>
                        <NativeSelect id="blog-limit" v-model.number="form.blog.limit">
                            <option :value="4">4 artigos (1 linha)</option>
                            <option :value="8">8 artigos (2 linhas)</option>
                        </NativeSelect>
                    </div>
                </div>
            </section>

            <div class="sticky bottom-0 z-10 -mx-1 flex items-center gap-3 border-t bg-background/95 px-1 py-4 backdrop-blur">
                <Button type="submit" :disabled="form.processing">Salvar página inicial</Button>
                <span v-if="form.isDirty && !form.processing" class="text-sm text-mute">Há alterações não salvas.</span>
                <span v-if="Object.keys(form.errors).length" class="text-sm font-bold text-destructive" role="alert">
                    Confira os campos marcados em vermelho.
                </span>
            </div>
        </form>
    </AdminLayout>
</template>
