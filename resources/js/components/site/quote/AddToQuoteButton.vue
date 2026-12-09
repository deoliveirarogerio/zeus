<script setup lang="ts">
import { useQuoteStore, type QuotableProduct } from '@/stores/quote';
import { Link } from '@inertiajs/vue3';
import { Check, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * "+ Adicionar ao orçamento". `compact` é a versão de texto usada nos cards da grade.
 */
const props = withDefaults(defineProps<{ product: QuotableProduct; quantity?: number; compact?: boolean }>(), {
    quantity: 1,
    compact: false,
});

const quote = useQuoteStore();
const inList = computed(() => quote.ready && quote.has(props.product.id));
const message = ref('');

const add = () => {
    message.value = quote.add(props.product, props.quantity)
        ? `${props.product.name} está na sua lista de orçamento.`
        : 'A lista de orçamento chegou ao limite de 50 produtos.';
};
</script>

<template>
    <div :class="compact ? 'mt-2' : ''">
        <template v-if="compact">
            <Link v-if="inList" href="/orcamento" class="inline-flex items-center gap-1 text-sm font-bold text-emerald-800 hover:underline">
                <Check class="size-4" aria-hidden="true" />Na lista de orçamento
            </Link>
            <button v-else type="button" class="inline-flex items-center gap-1 text-sm font-bold text-brand-dark hover:underline" @click="add">
                <Plus class="size-4" aria-hidden="true" />Adicionar ao orçamento
            </button>
        </template>
        <button v-else type="button" class="btn bg-brand-dark hover:bg-ink" @click="add">
            <Plus class="size-5" aria-hidden="true" />{{ inList ? 'Adicionar mais' : 'Adicionar ao orçamento' }}
        </button>
        <p class="sr-only" role="status" aria-live="polite">{{ message }}</p>
    </div>
</template>
