import { defineStore } from 'pinia';

/**
 * Lista de orçamento (seção 10.2). Fica no localStorage do navegador; o servidor nunca confia
 * nesses dados: no envio só usa o id e a quantidade e busca nome e código no banco.
 */
export interface QuoteListItem {
    id: number;
    name: string;
    sku: string | null;
    image: string;
    url: string;
    quantity: number;
    notes: string;
}

export type QuotableProduct = Pick<QuoteListItem, 'id' | 'name' | 'image' | 'url'> & { sku?: string | null };

const STORAGE_KEY = 'zeus.orcamento.v1';
const MAX_ITEMS = 50;
const MAX_QUANTITY = 9999;

const clampQuantity = (value: number) => Math.min(MAX_QUANTITY, Math.max(1, Math.floor(Number(value) || 1)));

const isItem = (value: unknown): value is QuoteListItem => {
    const item = value as QuoteListItem;
    return typeof item === 'object' && item !== null && Number.isInteger(item.id) && typeof item.name === 'string' && typeof item.url === 'string';
};

export const useQuoteStore = defineStore('quote', {
    state: () => ({
        items: [] as QuoteListItem[],
        // Só vira true no navegador, depois de ler o localStorage (no SSR a lista é sempre vazia).
        ready: false,
    }),

    getters: {
        count: (state) => state.items.length,
        has: (state) => (id: number) => state.items.some((item) => item.id === id),
    },

    actions: {
        /** Lê a lista salva e passa a gravar cada mudança. Chamar uma vez, no navegador. */
        load() {
            if (this.ready || typeof window === 'undefined') return;

            this.items = this.read();
            this.ready = true;

            this.$subscribe((_mutation, state) => {
                try {
                    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state.items));
                } catch {
                    // Navegação privada ou armazenamento cheio: a lista vale só para esta aba.
                }
            });

            // Mantém outras abas abertas em sincronia.
            window.addEventListener('storage', (event) => {
                if (event.key === STORAGE_KEY) this.items = this.read();
            });
        },

        read(): QuoteListItem[] {
            try {
                const parsed: unknown = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? '[]');
                return Array.isArray(parsed)
                    ? parsed
                          .filter(isItem)
                          .slice(0, MAX_ITEMS)
                          .map((item) => ({
                              ...item,
                              sku: item.sku ?? null,
                              quantity: clampQuantity(item.quantity),
                              notes: String(item.notes ?? ''),
                          }))
                    : [];
            } catch {
                return [];
            }
        },

        /** Adiciona o produto ou soma a quantidade se ele já estiver na lista. */
        add(product: QuotableProduct, quantity = 1): boolean {
            const existing = this.items.find((item) => item.id === product.id);
            if (existing) {
                existing.quantity = clampQuantity(existing.quantity + quantity);
                return true;
            }
            if (this.items.length >= MAX_ITEMS) return false;
            this.items.push({
                id: product.id,
                name: product.name,
                sku: product.sku ?? null,
                image: product.image,
                url: product.url,
                quantity: clampQuantity(quantity),
                notes: '',
            });
            return true;
        },

        setQuantity(id: number, quantity: number) {
            const item = this.items.find((i) => i.id === id);
            if (item) item.quantity = clampQuantity(quantity);
        },

        remove(id: number) {
            this.items = this.items.filter((item) => item.id !== id);
        },

        clear() {
            this.items = [];
        },
    },
});
