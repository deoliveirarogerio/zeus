<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { router, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ImagePlus, Save, Trash2 } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';

interface ImageRow {
    id: number;
    thumb: string;
    alt: string | null;
}

/**
 * Galeria do produto no painel. Cada ação salva na hora (sem depender do botão Salvar do formulário)
 * e preserva o que já foi digitado no formulário.
 */
const props = defineProps<{ productId: number; images: ImageRow[] }>();

const page = usePage();
const errors = computed(() => page.props.errors as Record<string, string>);
const uploadError = computed(() => errors.value.images ?? Object.entries(errors.value).find(([key]) => key.startsWith('images.'))?.[1]);

const alts = reactive<Record<number, string>>({});
watch(
    () => props.images,
    (images) => images.forEach((image) => (alts[image.id] = image.alt ?? '')),
    { immediate: true },
);

const busy = ref(false);
const options = { preserveScroll: true, preserveState: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) };

const fileInput = ref<HTMLInputElement | null>(null);
const upload = (event: Event) => {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    if (!files.length) return;
    router.post(
        route('admin.products.images.store', props.productId),
        { images: files },
        {
            ...options,
            forceFormData: true,
            onFinish: () => {
                busy.value = false;
                if (fileInput.value) fileInput.value.value = '';
            },
        },
    );
};

const saveAlt = (image: ImageRow) => router.patch(route('admin.products.images.update', image.id), { alt: alts[image.id] }, options);

const move = (index: number, direction: -1 | 1) => {
    const ids = props.images.map((image) => image.id);
    const target = index + direction;
    [ids[index], ids[target]] = [ids[target], ids[index]];
    router.put(route('admin.products.images.reorder', props.productId), { ids }, options);
};

const confirmOpen = ref(false);
const toDelete = ref<ImageRow | null>(null);
const askDelete = (image: ImageRow) => {
    toDelete.value = image;
    confirmOpen.value = true;
};
const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.products.images.destroy', toDelete.value.id), {
        ...options,
        onFinish: () => {
            busy.value = false;
            confirmOpen.value = false;
        },
    });
};
</script>

<template>
    <section class="space-y-4 border bg-white p-6" aria-labelledby="fotos-titulo">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="fotos-titulo" class="text-lg font-black">Fotos</h2>
                <p class="text-sm text-mute">JPG, PNG ou WebP até 5 MB. Convertidas para WebP. A primeira foto é a capa.</p>
            </div>
            <Button type="button" variant="outline" :disabled="busy" @click="fileInput?.click()"><ImagePlus />Enviar fotos</Button>
            <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" tabindex="-1" @change="upload" />
        </div>
        <InputError :message="uploadError" />

        <p v-if="images.length === 0" class="border border-dashed py-8 text-center text-sm text-mute">
            Nenhuma foto. O site mostra uma imagem provisória até a primeira foto ser enviada.
        </p>

        <ul v-else class="grid gap-3">
            <li v-for="(image, index) in images" :key="image.id" class="grid gap-2 border p-3">
                <div class="flex items-start gap-3">
                    <img :src="image.thumb" alt="" width="80" height="80" class="size-20 shrink-0 border object-contain" />
                    <span v-if="index === 0" class="bg-brand-soft px-1.5 py-0.5 text-xs font-bold text-brand-dark">Capa</span>
                    <div class="ml-auto flex gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            :disabled="busy || index === 0"
                            aria-label="Mover para cima"
                            @click="move(index, -1)"
                        >
                            <ArrowUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            :disabled="busy || index === images.length - 1"
                            aria-label="Mover para baixo"
                            @click="move(index, 1)"
                        >
                            <ArrowDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="text-destructive hover:text-destructive"
                            :disabled="busy"
                            aria-label="Excluir foto"
                            @click="askDelete(image)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </div>
                <div>
                    <label :for="`alt-${image.id}`" class="text-xs font-bold">Texto alternativo</label>
                    <div class="mt-1 flex gap-2">
                        <Input :id="`alt-${image.id}`" v-model="alts[image.id]" placeholder="Descreva a foto (ex.: vista frontal)" />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            :disabled="busy"
                            aria-label="Salvar texto alternativo"
                            @click="saveAlt(image)"
                        >
                            <Save />
                        </Button>
                    </div>
                </div>
            </li>
        </ul>

        <ConfirmDialog v-model:open="confirmOpen" :processing="busy" description="A foto será apagada do servidor." @confirm="destroy" />
    </section>
</template>
