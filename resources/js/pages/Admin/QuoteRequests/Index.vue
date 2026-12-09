<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import QuoteStatusBadge from '@/components/admin/QuoteStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { IdOption, Option, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Eye, FileDown } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface QuoteRow {
    id: number;
    protocol: string;
    name: string;
    company: string | null;
    city: string;
    status: string;
    status_label: string;
    items_count: number;
    assignee: string | null;
    created_at: string;
}

const props = defineProps<{
    quotes: Paginated<QuoteRow>;
    filters: { q?: string; status?: string; assigned?: string; from?: string; to?: string };
    statuses: Option[];
    users: IdOption[];
    counts: Record<string, number>;
}>();

const filters = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
    assigned: props.filters.assigned ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

const query = computed(() => Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '')));

watchDebounced(
    filters,
    () => router.get(route('admin.quote-requests.index'), query.value, { preserveState: true, preserveScroll: true, replace: true }),
    { debounce: 300 },
);

const exportUrl = computed(() => route('admin.quote-requests.export', query.value));
</script>

<template>
    <Head title="Orçamentos" />

    <AdminLayout :breadcrumbs="[{ title: 'Orçamentos' }]">
        <PageHeader title="Orçamentos" description="Pedidos enviados pelo site.">
            <template #actions>
                <Button variant="outline" as-child>
                    <a :href="exportUrl"><FileDown />Exportar CSV</a>
                </Button>
            </template>
        </PageHeader>

        <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Filtrar por situação">
            <button
                type="button"
                :class="[
                    'border px-3 py-1.5 text-sm font-bold',
                    filters.status === '' ? 'border-primary bg-primary text-primary-foreground' : 'bg-white hover:bg-accent',
                ]"
                :aria-pressed="filters.status === ''"
                @click="filters.status = ''"
            >
                Todos
            </button>
            <button
                v-for="status in statuses"
                :key="status.value"
                type="button"
                :class="[
                    'border px-3 py-1.5 text-sm font-bold',
                    filters.status === status.value ? 'border-primary bg-primary text-primary-foreground' : 'bg-white hover:bg-accent',
                ]"
                :aria-pressed="filters.status === status.value"
                @click="filters.status = status.value"
            >
                {{ status.label }} <span class="font-normal">({{ counts[status.value] ?? 0 }})</span>
            </button>
        </div>

        <div class="mb-4 grid gap-3 md:grid-cols-[1fr_200px_160px_160px]">
            <Input v-model="filters.q" type="search" placeholder="Protocolo, nome, empresa ou e-mail" aria-label="Buscar orçamentos" />
            <NativeSelect v-model="filters.assigned" aria-label="Filtrar por responsável">
                <option value="">Todos os responsáveis</option>
                <option value="none">Sem responsável</option>
                <option v-for="user in users" :key="user.value" :value="String(user.value)">{{ user.label }}</option>
            </NativeSelect>
            <Input v-model="filters.from" type="date" aria-label="Recebidos a partir de" />
            <Input v-model="filters.to" type="date" aria-label="Recebidos até" />
        </div>

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Protocolo</th>
                        <th scope="col" class="px-4 py-3 font-bold">Cliente</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold md:table-cell">Itens</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold lg:table-cell">Responsável</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="quote in quotes.data"
                        :key="quote.id"
                        :class="['border-b last:border-0 hover:bg-muted/30', quote.status === 'new' ? 'font-bold' : '']"
                    >
                        <td class="px-4 py-3">
                            <Link :href="route('admin.quote-requests.show', quote.id)" class="text-ink hover:underline">{{ quote.protocol }}</Link>
                            <span class="block text-xs font-normal text-mute">{{ quote.created_at }}</span>
                        </td>
                        <td class="px-4 py-3">
                            {{ quote.name }}
                            <span class="block text-xs font-normal text-mute">{{ [quote.company, quote.city].filter(Boolean).join(' · ') }}</span>
                        </td>
                        <td class="hidden px-4 py-3 font-normal md:table-cell">{{ quote.items_count || 'Geral' }}</td>
                        <td class="px-4 py-3"><QuoteStatusBadge :status="quote.status" :label="quote.status_label" /></td>
                        <td class="hidden px-4 py-3 font-normal text-mute lg:table-cell">{{ quote.assignee ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <Button variant="ghost" size="icon" as-child>
                                <Link :href="route('admin.quote-requests.show', quote.id)" :aria-label="`Abrir ${quote.protocol}`"><Eye /></Link>
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="quotes.data.length === 0">
                        <td colspan="6" class="px-4 py-10 text-center text-mute">Nenhum pedido encontrado.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="quotes.links" :from="quotes.from" :to="quotes.to" :total="quotes.total" />
    </AdminLayout>
</template>
