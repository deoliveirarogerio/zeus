<script setup lang="ts">
import { useSite } from '@/composables/useSite';
import { ChevronDown, Globe } from 'lucide-vue-next';

const { site } = useSite();
</script>

<template>
    <div class="bg-brand text-xs font-medium text-white">
        <div class="site-container flex items-center justify-between py-1.5">
            <span>{{ site.company.name }} — {{ site.company.brand }}</span>
            <!-- Seletor de idioma só visual nesta fase (multi-idioma no backlog, seção 18). -->
            <span class="flex items-center gap-1" aria-label="Idioma: Português">
                <Globe class="size-4" :stroke-width="1.5" aria-hidden="true" />
                Português
                <ChevronDown class="size-4" :stroke-width="1.5" aria-hidden="true" />
            </span>
        </div>
    </div>
</template>
