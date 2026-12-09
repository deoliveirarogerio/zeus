<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

type SlideStatus = 'active' | 'scheduled' | 'expired' | 'inactive';

interface SlideRow {
    id: number;
    title: string;
    eyebrow: string | null;
    thumb: string;
    status: SlideStatus;
    starts_at: string | null;
    ends_at: string | null;
}

const props = defineProps<{ slides: SlideRow[] }>();

const statusLabel: Record<SlideStatus, { label: string; class: string }> = {
    active: { label: 'No ar', class: 'bg-emerald-50 text-emerald-800' },
    scheduled: { label: 'Agendado', class: 'bg-sky-50 text-sky-800' },
    expired: { label: 'Encerrado', class: 'bg-amber-50 text-amber-900' },
    inactive: { label: 'Inativo', class: 'bg-muted text-mute' },
};

const period = (slide: SlideRow) => {
    if (slide.starts_at && slide.ends_at) return `De ${slide.starts_at} até ${slide.ends_at}`;
    if (slide.starts_at) return `A partir de ${slide.starts_at}`;
    if (slide.ends_at) return `Até ${slide.ends_at}`;
    return 'Sem período definido';
};

const reordering = ref(false);

// Ordem por botões (acessível por teclado); a lista completa vai para o servidor.
const move = (index: number, direction: -1 | 1) => {
    const ids = props.slides.map((slide) => slide.id);
    const target = index + direction;
    [ids[index], ids[target]] = [ids[target], ids[index]];
    router.put(
        route('admin.slides.reorder'),
        { ids },
        {
            preserveScroll: true,
            onStart: () => (reordering.value = true),
            onFinish: () => (reordering.value = false),
        },
    );
};

const toDelete = ref<SlideRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (slide: SlideRow) => {
    toDelete.value = slide;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.slides.destroy', toDelete.value.id), {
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
    <Head title="Slides" />

    <AdminLayout :breadcrumbs="[{ title: 'Slides' }]">
        <PageHeader
            title="Slides da home"
            description="Aparecem no topo da página inicial, na ordem abaixo. Slides inativos ou fora do período não são exibidos."
        >
            <template #actions>
                <Button as-child>
                    <Link :href="route('admin.slides.create')"><Plus />Novo slide</Link>
                </Button>
            </template>
        </PageHeader>

        <ol class="space-y-3">
            <li v-for="(slide, index) in slides" :key="slide.id" class="flex flex-col gap-4 border bg-white p-4 sm:flex-row sm:items-center">
                <img :src="slide.thumb" alt="" width="192" height="72" class="aspect-[1920/720] w-full border object-cover sm:w-48" />
                <div class="min-w-0 flex-1">
                    <p v-if="slide.eyebrow" class="text-xs font-bold tracking-wide text-mute">{{ slide.eyebrow }}</p>
                    <p class="font-bold text-ink">{{ slide.title }}</p>
                    <p class="mt-1 text-sm text-mute">{{ period(slide) }}</p>
                </div>
                <span :class="['inline-block self-start px-2 py-0.5 text-xs font-bold sm:self-center', statusLabel[slide.status].class]">
                    {{ statusLabel[slide.status].label }}
                </span>
                <div class="flex gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        :disabled="index === 0 || reordering"
                        :aria-label="`Subir ${slide.title}`"
                        @click="move(index, -1)"
                    >
                        <ArrowUp />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        :disabled="index === slides.length - 1 || reordering"
                        :aria-label="`Descer ${slide.title}`"
                        @click="move(index, 1)"
                    >
                        <ArrowDown />
                    </Button>
                    <Button variant="ghost" size="icon" as-child>
                        <Link :href="route('admin.slides.edit', slide.id)" :aria-label="`Editar ${slide.title}`"><Pencil /></Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="text-destructive hover:text-destructive"
                        :aria-label="`Excluir ${slide.title}`"
                        @click="askDelete(slide)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </li>
        </ol>

        <p v-if="slides.length === 0" class="border bg-white px-4 py-10 text-center text-mute">
            Nenhum slide cadastrado. Sem slides, o topo da home fica só com a faixa escura.
        </p>

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`O slide ${toDelete?.title} e as suas imagens serão excluídos.`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
