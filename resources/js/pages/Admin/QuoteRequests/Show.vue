<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import QuoteStatusBadge from '@/components/admin/QuoteStatusBadge.vue';
import { Button } from '@/components/ui/button';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { formatBytes, formatWhatsapp, whatsappHref } from '@/lib/format';
import type { IdOption, Option } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Download, ImageIcon, Mail, MessageCircle, Paperclip, Phone, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Quote {
    id: number;
    protocol: string;
    name: string;
    company: string | null;
    document: string | null;
    email: string;
    phone: string;
    city: string;
    state: string;
    message: string | null;
    internal_notes: string | null;
    assigned_to: number | null;
    status: string;
    status_label: string;
    elevator: { label: string; value: string }[];
    source: Record<string, string>;
    created_at: string;
    updated_at: string;
    updated_by: string | null;
    consent_at: string;
    consent_ip: string | null;
    consent_text: string;
    items: { id: number; name: string; sku: string | null; quantity: number; notes: string | null; edit_url: string | null }[];
    attachments: { id: number; name: string; size: number; is_image: boolean; url: string }[];
}

const props = defineProps<{ quote: Quote; statuses: Option[]; users: IdOption[] }>();

const form = useForm({
    status: props.quote.status,
    assigned_to: props.quote.assigned_to ?? ('' as number | ''),
    internal_notes: props.quote.internal_notes ?? '',
});

const save = () =>
    form
        .transform((data) => ({ ...data, assigned_to: data.assigned_to === '' ? null : data.assigned_to }))
        .put(route('admin.quote-requests.update', props.quote.id), { preserveScroll: true });

const phoneDigits = computed(() => props.quote.phone.replace(/\D/g, ''));
const whatsapp = computed(() =>
    whatsappHref(`55${phoneDigits.value}`, `Olá, ${props.quote.name}! Sobre o seu pedido de orçamento ${props.quote.protocol} na Zeus Comandos.`),
);
const totalUnits = computed(() => props.quote.items.reduce((sum, item) => sum + item.quantity, 0));

const confirmOpen = ref(false);
const deleting = ref(false);
const destroy = () =>
    router.delete(route('admin.quote-requests.destroy', props.quote.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmOpen.value = false;
        },
    });

const sourceLabels: Record<string, string> = {
    utm_source: 'Origem (utm_source)',
    utm_medium: 'Mídia (utm_medium)',
    utm_campaign: 'Campanha (utm_campaign)',
    utm_term: 'Termo (utm_term)',
    utm_content: 'Conteúdo (utm_content)',
    referrer: 'Veio do site',
    landing: 'Página de entrada',
};
</script>

<template>
    <Head :title="quote.protocol" />

    <AdminLayout :breadcrumbs="[{ title: 'Orçamentos', href: route('admin.quote-requests.index') }, { title: quote.protocol }]">
        <PageHeader :title="quote.protocol" :description="`Recebido em ${quote.created_at}`">
            <template #actions>
                <QuoteStatusBadge :status="quote.status" :label="quote.status_label" class="self-center text-sm" />
            </template>
        </PageHeader>

        <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
            <div class="space-y-6">
                <section class="border bg-white p-6">
                    <h2 class="text-lg font-black">Cliente</h2>
                    <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-bold uppercase text-mute">Nome</dt>
                            <dd>{{ quote.name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-mute">Empresa</dt>
                            <dd>{{ quote.company ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-mute">CPF/CNPJ</dt>
                            <dd>{{ quote.document ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-mute">Cidade</dt>
                            <dd>{{ quote.city }}/{{ quote.state }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-mute">E-mail</dt>
                            <dd>
                                <a :href="`mailto:${quote.email}?subject=Orçamento ${quote.protocol}`" class="text-primary hover:underline">{{
                                    quote.email
                                }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-mute">Telefone</dt>
                            <dd>{{ formatWhatsapp(quote.phone) }}</dd>
                        </div>
                    </dl>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" as-child>
                            <a :href="`mailto:${quote.email}?subject=Orçamento ${quote.protocol}`"><Mail />Responder por e-mail</a>
                        </Button>
                        <Button variant="outline" size="sm" as-child>
                            <a :href="`tel:+55${phoneDigits}`"><Phone />Ligar</a>
                        </Button>
                        <Button v-if="whatsapp" variant="outline" size="sm" as-child>
                            <a :href="whatsapp" target="_blank" rel="noopener"><MessageCircle />WhatsApp</a>
                        </Button>
                    </div>
                </section>

                <section class="border bg-white p-6">
                    <h2 class="text-lg font-black">
                        Itens <span class="text-sm font-normal text-mute">({{ quote.items.length }} produto(s), {{ totalUnits }} unidade(s))</span>
                    </h2>
                    <p v-if="!quote.items.length" class="mt-3 text-sm text-mute">Pedido sem produtos (orçamento geral). Veja as observações.</p>
                    <table v-else class="mt-4 w-full text-left text-sm">
                        <thead class="border-b text-xs uppercase text-mute">
                            <tr>
                                <th scope="col" class="py-2 pr-3 font-bold">Produto</th>
                                <th scope="col" class="py-2 pr-3 font-bold">Qtd.</th>
                                <th scope="col" class="py-2 font-bold">Observação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in quote.items" :key="item.id" class="border-b last:border-0">
                                <td class="py-3 pr-3">
                                    <Link v-if="item.edit_url" :href="item.edit_url" class="font-bold hover:underline">{{ item.name }}</Link>
                                    <span v-else class="font-bold">{{ item.name }}</span>
                                    <span v-if="item.sku" class="block text-xs text-mute">{{ item.sku }}</span>
                                </td>
                                <td class="py-3 pr-3">{{ item.quantity }}</td>
                                <td class="py-3 text-mute">{{ item.notes ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section v-if="quote.elevator.length || quote.message" class="border bg-white p-6">
                    <h2 class="text-lg font-black">Elevador e observações</h2>
                    <dl v-if="quote.elevator.length" class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div v-for="detail in quote.elevator" :key="detail.label">
                            <dt class="text-xs font-bold uppercase text-mute">{{ detail.label }}</dt>
                            <dd>{{ detail.value }}</dd>
                        </div>
                    </dl>
                    <p v-if="quote.message" class="mt-4 whitespace-pre-line text-sm">{{ quote.message }}</p>
                </section>

                <section v-if="quote.attachments.length" class="border bg-white p-6">
                    <h2 class="text-lg font-black">Anexos</h2>
                    <ul class="mt-3 grid gap-2">
                        <li v-for="file in quote.attachments" :key="file.id" class="flex items-center gap-3 border px-3 py-2 text-sm">
                            <component :is="file.is_image ? ImageIcon : Paperclip" class="size-4 text-mute" aria-hidden="true" />
                            <span class="flex-1 truncate"
                                >{{ file.name }} <span class="text-xs text-mute">({{ formatBytes(file.size) }})</span></span
                            >
                            <a :href="file.url" class="inline-flex items-center gap-1 font-bold text-primary hover:underline"
                                ><Download class="size-4" />Baixar</a
                            >
                        </li>
                    </ul>
                </section>

                <section class="border bg-white p-6 text-sm">
                    <h2 class="text-lg font-black">Consentimento e origem</h2>
                    <p class="mt-3">
                        Aceito em <strong>{{ quote.consent_at }}</strong><template v-if="quote.consent_ip"> pelo IP {{ quote.consent_ip }}</template
                        >:
                    </p>
                    <blockquote class="mt-2 border-l-4 border-primary pl-3 text-mute">{{ quote.consent_text }}</blockquote>
                    <dl v-if="Object.keys(quote.source).length" class="mt-4 grid gap-2 sm:grid-cols-2">
                        <div v-for="(value, key) in quote.source" :key="key">
                            <dt class="text-xs font-bold uppercase text-mute">{{ sourceLabels[key] ?? key }}</dt>
                            <dd class="break-all">{{ value }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <aside class="space-y-6">
                <form class="space-y-4 border bg-white p-6 xl:sticky xl:top-4" @submit.prevent="save">
                    <h2 class="text-lg font-black">Atendimento</h2>
                    <div class="grid gap-2">
                        <Label for="status">Situação</Label>
                        <NativeSelect id="status" v-model="form.status">
                            <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.status" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="assigned_to">Responsável</Label>
                        <NativeSelect id="assigned_to" v-model="form.assigned_to">
                            <option value="">Ninguém</option>
                            <option v-for="user in users" :key="user.value" :value="user.value">{{ user.label }}</option>
                        </NativeSelect>
                        <InputError :message="form.errors.assigned_to" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="internal_notes">Notas internas</Label>
                        <textarea
                            id="internal_notes"
                            v-model="form.internal_notes"
                            rows="6"
                            maxlength="10000"
                            placeholder="Só a equipe vê. Ex.: proposta enviada em 10/12, aguardando retorno."
                            class="w-full border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <InputError :message="form.errors.internal_notes" />
                    </div>
                    <Button type="submit" :disabled="form.processing || !form.isDirty">Salvar</Button>
                    <p class="text-xs text-mute">
                        Última alteração em {{ quote.updated_at }}<template v-if="quote.updated_by"> por {{ quote.updated_by }}</template
                        >.
                    </p>
                </form>

                <Button variant="ghost" class="text-destructive hover:text-destructive" @click="confirmOpen = true"><Trash2 />Excluir pedido</Button>
            </aside>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`O pedido ${quote.protocol} sai da lista (fica guardado na lixeira do banco).`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
