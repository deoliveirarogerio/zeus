<script setup lang="ts">
import AdminLogo from '@/components/admin/AdminLogo.vue';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-muted/40 px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex justify-center">
                <AdminLogo class="h-16 w-auto" />
            </div>
            <div class="border bg-white p-6 shadow-card sm:p-8">
                <h1 class="text-xl font-black text-ink">{{ title }}</h1>
                <p v-if="description" class="mt-1 text-sm text-mute">{{ description }}</p>
                <div class="mt-6">
                    <slot />
                </div>
            </div>
            <p class="mt-6 text-center text-xs text-mute">Painel administrativo · Shadow Sistemas</p>
        </div>
    </div>
</template>
