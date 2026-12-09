<script setup lang="ts">
import { useQuoteStore } from '@/stores/quote';
import { Link } from '@inertiajs/vue3';
import { ReceiptText } from 'lucide-vue-next';
import { computed } from 'vue';

/** Atalho para a lista de orçamento com o total de itens (seção 5). */
const quote = useQuoteStore();
const label = computed(() => (quote.count === 1 ? 'Lista de orçamento: 1 item' : `Lista de orçamento: ${quote.count} itens`));
</script>

<template>
    <Link
        href="/orcamento"
        :aria-label="label"
        :title="label"
        class="relative grid size-10 place-items-center rounded-full text-brand hover:bg-brand-soft"
    >
        <ReceiptText class="size-6" :stroke-width="1.5" aria-hidden="true" />
        <span
            v-if="quote.count > 0"
            class="absolute -right-0.5 -top-0.5 grid min-w-5 place-items-center rounded-full bg-brand-dark px-1 text-xs font-bold leading-5 text-white"
            aria-hidden="true"
        >
            {{ quote.count }}
        </span>
    </Link>
</template>
