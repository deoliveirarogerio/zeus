<script setup lang="ts">
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link2,
    List,
    ListOrdered,
    LoaderCircle,
    Minus,
    Quote,
    Redo2,
    Undo2,
    Unlink,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch, type Component } from 'vue';

/**
 * Editor rico do painel (seção 10.1). O HTML é sanitizado no servidor (Purifier, perfil "editor").
 * Com `uploadUrl`, mostra o botão de imagem: o arquivo é enviado ao servidor (convertido para WebP)
 * e inserido no texto com o texto alternativo informado.
 */
const props = defineProps<{ id?: string; placeholder?: string; invalid?: boolean; uploadUrl?: string }>();
const model = defineModel<string | null>({ required: true });

const editor = useEditor({
    content: model.value ?? '',
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            code: false,
            codeBlock: false,
            link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
        }),
        Placeholder.configure({ placeholder: props.placeholder ?? 'Escreva aqui…' }),
        Image.configure({ inline: false, allowBase64: false }),
    ],
    editorProps: {
        attributes: {
            class: 'rich-text min-h-60 px-4 py-3 focus:outline-none',
            ...(props.id ? { id: props.id } : {}),
            role: 'textbox',
            'aria-multiline': 'true',
        },
    },
    onUpdate: ({ editor }) => {
        model.value = editor.isEmpty ? '' : editor.getHTML();
    },
});

// Mantém o editor em sincronia se o valor mudar por fora (ex.: form.reset()).
watch(model, (value) => {
    if (editor.value && value !== editor.value.getHTML() && !(value === '' && editor.value.isEmpty)) {
        editor.value.commands.setContent(value ?? '', { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

const setLink = () => {
    if (!editor.value) return;
    const previous = editor.value.getAttributes('link').href as string | undefined;
    const url = window.prompt('Endereço do link (https://…)', previous ?? 'https://');
    if (url === null) return;
    if (url.trim() === '') {
        editor.value.chain().focus().extendMarkRange('link').unsetLink().run();
        return;
    }
    editor.value.chain().focus().extendMarkRange('link').setLink({ href: url.trim() }).run();
};

// Envio de imagem para o texto.
const fileInput = ref<HTMLInputElement | null>(null);
const uploading = ref(false);
const uploadError = ref('');

const xsrfToken = () => decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '');

const uploadImage = async (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file || !props.uploadUrl || !editor.value) return;

    const alt = window.prompt('Descreva a imagem para quem não pode vê-la (texto alternativo):', '');
    if (alt === null) return;

    uploading.value = true;
    uploadError.value = '';
    try {
        const body = new FormData();
        body.append('image', file);
        const response = await fetch(props.uploadUrl, {
            method: 'POST',
            body,
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            uploadError.value = data?.errors?.image?.[0] ?? data?.message ?? 'Não foi possível enviar a imagem.';
            return;
        }
        editor.value.chain().focus().setImage({ src: data.url, alt: alt.trim() }).run();
    } catch {
        uploadError.value = 'Não foi possível enviar a imagem. Verifique a conexão e tente de novo.';
    } finally {
        uploading.value = false;
    }
};

interface Tool {
    label: string;
    icon: Component;
    action: () => void;
    active?: () => boolean;
}

const baseTools: Tool[][] = [
    [
        {
            label: 'Negrito',
            icon: Bold,
            action: () => editor.value?.chain().focus().toggleBold().run(),
            active: () => !!editor.value?.isActive('bold'),
        },
        {
            label: 'Itálico',
            icon: Italic,
            action: () => editor.value?.chain().focus().toggleItalic().run(),
            active: () => !!editor.value?.isActive('italic'),
        },
    ],
    [
        {
            label: 'Título',
            icon: Heading2,
            action: () => editor.value?.chain().focus().toggleHeading({ level: 2 }).run(),
            active: () => !!editor.value?.isActive('heading', { level: 2 }),
        },
        {
            label: 'Subtítulo',
            icon: Heading3,
            action: () => editor.value?.chain().focus().toggleHeading({ level: 3 }).run(),
            active: () => !!editor.value?.isActive('heading', { level: 3 }),
        },
    ],
    [
        {
            label: 'Lista',
            icon: List,
            action: () => editor.value?.chain().focus().toggleBulletList().run(),
            active: () => !!editor.value?.isActive('bulletList'),
        },
        {
            label: 'Lista numerada',
            icon: ListOrdered,
            action: () => editor.value?.chain().focus().toggleOrderedList().run(),
            active: () => !!editor.value?.isActive('orderedList'),
        },
        {
            label: 'Citação',
            icon: Quote,
            action: () => editor.value?.chain().focus().toggleBlockquote().run(),
            active: () => !!editor.value?.isActive('blockquote'),
        },
        { label: 'Linha divisória', icon: Minus, action: () => editor.value?.chain().focus().setHorizontalRule().run() },
    ],
    [
        { label: 'Inserir link', icon: Link2, action: setLink, active: () => !!editor.value?.isActive('link') },
        { label: 'Remover link', icon: Unlink, action: () => editor.value?.chain().focus().unsetLink().run() },
    ],
    [
        { label: 'Desfazer', icon: Undo2, action: () => editor.value?.chain().focus().undo().run() },
        { label: 'Refazer', icon: Redo2, action: () => editor.value?.chain().focus().redo().run() },
    ],
];

const tools = computed<Tool[][]>(() => {
    if (!props.uploadUrl) return baseTools;
    const imageTool: Tool = {
        label: uploading.value ? 'Enviando imagem…' : 'Inserir imagem',
        icon: uploading.value ? LoaderCircle : ImagePlus,
        action: () => fileInput.value?.click(),
    };
    return [...baseTools.slice(0, 3), [...baseTools[3], imageTool], ...baseTools.slice(4)];
});
</script>

<template>
    <div :class="['border bg-white focus-within:ring-1 focus-within:ring-ring', invalid ? 'border-destructive' : 'border-input']">
        <div class="flex flex-wrap gap-1 border-b bg-muted/40 p-1" role="toolbar" aria-label="Formatação do texto">
            <div v-for="(group, index) in tools" :key="index" class="flex gap-0.5 border-r pr-1 last:border-0">
                <button
                    v-for="tool in group"
                    :key="tool.label"
                    type="button"
                    :title="tool.label"
                    :aria-label="tool.label"
                    :aria-pressed="tool.active ? tool.active() : undefined"
                    :class="['grid size-8 place-items-center hover:bg-accent', tool.active?.() ? 'bg-accent text-primary' : 'text-ink']"
                    @click="tool.action"
                >
                    <component :is="tool.icon" class="size-4" />
                </button>
            </div>
        </div>
        <EditorContent :editor="editor" />
        <input
            v-if="uploadUrl"
            ref="fileInput"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="hidden"
            tabindex="-1"
            @change="uploadImage"
        />
        <p v-if="uploadError" class="border-t px-4 py-2 text-sm text-destructive" role="alert">{{ uploadError }}</p>
    </div>
</template>

<style>
/* Placeholder do TipTap (primeiro parágrafo vazio). */
.tiptap p.is-editor-empty:first-child::before {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
    color: theme('colors.mute');
}
</style>
