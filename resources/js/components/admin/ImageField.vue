<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * Campo de imagem com prévia. Sem imagem própria, mostra a foto padrão do site (`fallback`).
 */
const props = defineProps<{
    id: string;
    label: string;
    hint: string;
    current: string | null;
    fallback: string;
    error?: string;
    previewClass?: string;
}>();

const file = defineModel<File | null>({ default: null });
const remove = defineModel<boolean>('remove', { default: false });

const preview = ref<string | null>(null);
const src = computed(() => preview.value ?? (remove.value ? null : props.current) ?? props.fallback);
const isDefault = computed(() => !preview.value && (remove.value || !props.current));

const pick = (event: Event) => {
    const chosen = (event.target as HTMLInputElement).files?.[0] ?? null;
    file.value = chosen;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = chosen ? URL.createObjectURL(chosen) : null;
    if (chosen) remove.value = false;
};

const input = ref<HTMLInputElement | null>(null);

/** Limpa a prévia depois de salvar (o arquivo já virou a imagem atual). */
const clear = () => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = null;
    if (input.value) input.value.value = '';
};

defineExpose({ clear });
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value));
</script>

<template>
    <div class="grid gap-2">
        <Label :for="id">{{ label }}</Label>
        <div class="relative">
            <img :src="src" alt="" :class="['border object-cover', previewClass ?? 'aspect-[3/2] w-full max-w-sm']" />
            <span v-if="isDefault" class="absolute left-2 top-2 bg-ink/80 px-2 py-0.5 text-xs font-bold text-white">Foto padrão</span>
        </div>
        <input :id="id" ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="w-full max-w-full text-sm" @change="pick" />
        <p class="text-xs text-mute">{{ hint }}</p>
        <Label v-if="current" :for="`${id}-remove`" class="flex items-center gap-2 font-normal">
            <Checkbox :id="`${id}-remove`" v-model:checked="remove" :disabled="!!file" />
            Voltar para a foto padrão
        </Label>
        <InputError :message="error" />
    </div>
</template>
