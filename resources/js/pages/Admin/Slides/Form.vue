<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{
    slide: {
        id: number;
        eyebrow: string | null;
        title: string;
        subtitle: string | null;
        button_label: string | null;
        button_url: string | null;
        position: number;
        active: boolean;
        starts_at: string | null;
        ends_at: string | null;
        image: string | null;
        image_mobile: string | null;
    } | null;
}>();

const title = computed(() => (props.slide ? 'Editar slide' : 'Novo slide'));

const form = useForm({
    _method: props.slide ? 'put' : 'post',
    eyebrow: props.slide?.eyebrow ?? '',
    title: props.slide?.title ?? '',
    subtitle: props.slide?.subtitle ?? '',
    button_label: props.slide?.button_label ?? '',
    button_url: props.slide?.button_url ?? '',
    position: props.slide?.position ?? ('' as number | ''),
    active: props.slide?.active ?? true,
    starts_at: props.slide?.starts_at ?? '',
    ends_at: props.slide?.ends_at ?? '',
    image: null as File | null,
    image_mobile: null as File | null,
    remove_image_mobile: false,
});

// Pré-visualização local da imagem escolhida (antes de salvar).
const preview = ref<string | null>(null);
const mobilePreview = ref<string | null>(null);
const imageSrc = computed(() => preview.value ?? props.slide?.image ?? null);
const mobileSrc = computed(() => mobilePreview.value ?? (form.remove_image_mobile ? null : (props.slide?.image_mobile ?? null)));

const pick = (event: Event, field: 'image' | 'image_mobile') => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form[field] = file;
    const target = field === 'image' ? preview : mobilePreview;
    if (target.value) URL.revokeObjectURL(target.value);
    target.value = file ? URL.createObjectURL(file) : null;
};

onBeforeUnmount(() => [preview.value, mobilePreview.value].forEach((url) => url && URL.revokeObjectURL(url)));

// Envio com arquivo: sempre POST multipart (o _method informa PUT na edição).
const submit = () => {
    const url = props.slide ? route('admin.slides.update', props.slide.id) : route('admin.slides.store');
    form.transform((data) => ({ ...data, active: data.active ? 1 : 0, remove_image_mobile: data.remove_image_mobile ? 1 : 0 })).post(url, {
        forceFormData: true,
    });
};

const textarea = 'w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring';
</script>

<template>
    <Head :title="title" />

    <AdminLayout :breadcrumbs="[{ title: 'Slides', href: route('admin.slides.index') }, { title }]">
        <PageHeader :title="title" />

        <form class="grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]" @submit.prevent="submit">
            <div class="space-y-5 border bg-white p-6">
                <div class="grid gap-2">
                    <Label for="image">Imagem {{ slide ? '' : '*' }}</Label>
                    <img v-if="imageSrc" :src="imageSrc" alt="" width="768" height="288" class="aspect-[1920/720] w-full border object-cover" />
                    <input
                        id="image"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="text-sm"
                        :required="!slide"
                        aria-describedby="image-help"
                        @change="pick($event, 'image')"
                    />
                    <p id="image-help" class="text-xs text-mute">
                        JPG, PNG ou WebP até 5 MB, ideal 1920×720 px (mínimo 1200 px de largura). Deixe o lado direito mais livre: o texto fica à
                        esquerda.
                    </p>
                    <InputError :message="form.errors.image" />
                </div>

                <div class="grid gap-2">
                    <Label for="eyebrow">Chamada (opcional)</Label>
                    <Input id="eyebrow" v-model="form.eyebrow" maxlength="60" placeholder="Ex.: LANÇAMENTO" />
                    <InputError :message="form.errors.eyebrow" />
                </div>

                <div class="grid gap-2">
                    <Label for="title">Título *</Label>
                    <Input id="title" v-model="form.title" required maxlength="255" />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="subtitle">Subtítulo</Label>
                    <textarea id="subtitle" v-model="form.subtitle" rows="2" maxlength="300" :class="textarea" />
                    <InputError :message="form.errors.subtitle" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="button_label">Texto do botão</Label>
                        <Input id="button_label" v-model="form.button_label" maxlength="60" placeholder="Ex.: Ver produtos" />
                        <InputError :message="form.errors.button_label" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="button_url">Link do botão</Label>
                        <Input id="button_url" v-model="form.button_url" maxlength="500" placeholder="/produtos ou https://…" />
                        <InputError :message="form.errors.button_url" />
                    </div>
                </div>
                <p class="-mt-3 text-xs text-mute">Sem texto e link, o slide aparece sem botão.</p>
            </div>

            <div class="space-y-5">
                <div class="space-y-4 border bg-white p-6">
                    <Label for="active" class="flex items-center gap-2 font-normal">
                        <Checkbox id="active" v-model:checked="form.active" />
                        Ativo
                    </Label>
                    <div class="grid gap-2">
                        <Label for="starts_at">Exibir a partir de</Label>
                        <Input id="starts_at" v-model="form.starts_at" type="datetime-local" />
                        <InputError :message="form.errors.starts_at" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="ends_at">Exibir até</Label>
                        <Input id="ends_at" v-model="form.ends_at" type="datetime-local" />
                        <InputError :message="form.errors.ends_at" />
                    </div>
                    <p class="text-xs text-mute">Deixe as datas em branco para exibir sempre. Útil para promoções e eventos.</p>
                    <div class="grid gap-2">
                        <Label for="position">Ordem</Label>
                        <Input id="position" v-model.number="form.position" type="number" min="0" placeholder="Último da lista" />
                        <InputError :message="form.errors.position" />
                    </div>
                </div>

                <div class="space-y-3 border bg-white p-6">
                    <Label for="image_mobile">Imagem para celular (opcional)</Label>
                    <img v-if="mobileSrc" :src="mobileSrc" alt="" width="240" height="320" class="w-40 border object-cover" />
                    <input
                        id="image_mobile"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="text-sm"
                        aria-describedby="image-mobile-help"
                        @change="pick($event, 'image_mobile')"
                    />
                    <p id="image-mobile-help" class="text-xs text-mute">
                        Usada em telas de até 767 px. Sem ela, o celular mostra um recorte da principal.
                    </p>
                    <Label v-if="slide?.image_mobile" for="remove_image_mobile" class="flex items-center gap-2 font-normal">
                        <Checkbox id="remove_image_mobile" v-model:checked="form.remove_image_mobile" />
                        Remover a imagem para celular
                    </Label>
                    <InputError :message="form.errors.image_mobile" />
                </div>

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">Salvar</Button>
                    <Button variant="outline" as-child>
                        <Link :href="route('admin.slides.index')">Cancelar</Link>
                    </Button>
                </div>
            </div>
        </form>
    </AdminLayout>
</template>
