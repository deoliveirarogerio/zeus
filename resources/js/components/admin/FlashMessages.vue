<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<SharedData>();
const visible = ref(true);

// Reexibe a cada nova mensagem vinda do servidor.
watch(
    () => page.props.flash,
    () => (visible.value = true),
    { deep: true },
);
</script>

<template>
    <div v-if="visible && (page.props.flash.success || page.props.flash.error)" class="mb-6" role="status">
        <div
            :class="[
                'flex items-start gap-3 border px-4 py-3 text-sm',
                page.props.flash.error
                    ? 'border-destructive/30 bg-destructive/10 text-destructive'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-800',
            ]"
        >
            <CircleAlert v-if="page.props.flash.error" class="mt-0.5 size-4 shrink-0" />
            <CircleCheck v-else class="mt-0.5 size-4 shrink-0" />
            <p class="flex-1">{{ page.props.flash.error ?? page.props.flash.success }}</p>
            <button type="button" class="opacity-70 hover:opacity-100" aria-label="Fechar mensagem" @click="visible = false">
                <X class="size-4" />
            </button>
        </div>
    </div>
</template>
