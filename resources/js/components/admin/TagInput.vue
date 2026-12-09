<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * Campo de tags: digite e tecle Enter (ou vírgula) para adicionar; Backspace no campo vazio remove a última.
 * Sugere as tags já existentes (datalist).
 */
const props = defineProps<{ id: string; suggestions: string[]; max?: number }>();
const model = defineModel<string[]>({ required: true });

const draft = ref('');
const listId = computed(() => `${props.id}-sugestoes`);
const available = computed(() => props.suggestions.filter((name) => !model.value.some((tag) => tag.toLowerCase() === name.toLowerCase())));

const add = () => {
    const name = draft.value.replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
    draft.value = '';
    if (!name || model.value.length >= (props.max ?? 15)) return;
    if (model.value.some((tag) => tag.toLowerCase() === name.toLowerCase())) return;
    model.value = [...model.value, name];
};

const remove = (index: number) => (model.value = model.value.filter((_, i) => i !== index));

const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        add();
    } else if (event.key === 'Backspace' && draft.value === '' && model.value.length) {
        remove(model.value.length - 1);
    }
};
</script>

<template>
    <div
        class="flex min-h-10 flex-wrap items-center gap-1.5 border border-input bg-background px-2 py-1.5 focus-within:ring-1 focus-within:ring-ring"
    >
        <span v-for="(tag, index) in model" :key="tag" class="inline-flex items-center gap-1 bg-brand-soft px-2 py-0.5 text-sm">
            {{ tag }}
            <button type="button" class="text-mute hover:text-ink" :aria-label="`Remover a tag ${tag}`" @click="remove(index)">
                <X class="size-3.5" />
            </button>
        </span>
        <input
            :id="id"
            v-model="draft"
            type="text"
            :list="listId"
            maxlength="60"
            class="min-w-32 flex-1 bg-transparent px-1 py-0.5 text-sm outline-none"
            placeholder="Digite e tecle Enter"
            @keydown="onKeydown"
            @change="draft && suggestions.includes(draft) && add()"
            @blur="add"
        />
        <datalist :id="listId">
            <option v-for="name in available" :key="name" :value="name" />
        </datalist>
    </div>
</template>
