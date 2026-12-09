<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        confirmLabel?: string;
        processing?: boolean;
    }>(),
    {
        title: 'Confirmar exclusão',
        description: 'Esta ação não pode ser desfeita.',
        confirmLabel: 'Excluir',
        processing: false,
    },
);

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ confirm: [] }>();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ description }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button variant="outline" @click="open = false">Cancelar</Button>
                <Button variant="destructive" :disabled="processing" @click="emit('confirm')">{{ confirmLabel }}</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
