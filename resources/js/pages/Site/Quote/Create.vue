<script setup lang="ts">
import TurnstileWidget from '@/components/site/quote/TurnstileWidget.vue';
import { useSite } from '@/composables/useSite';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { maskDocument, maskPhone } from '@/lib/format';
import { useQuoteStore } from '@/stores/quote';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { MessageCircle, Minus, Paperclip, Plus, Send, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    consentText: string;
    elevatorFields: { key: string; label: string }[];
    states: string[];
    maxAttachments: number;
    turnstileSiteKey: string | null;
    honeypot: string;
}>();

const quote = useQuoteStore();
const { whatsappLink } = useSite();

const form = useForm({
    name: '',
    company: '',
    document: '',
    email: '',
    phone: '',
    city: '',
    state: '',
    message: '',
    elevator: Object.fromEntries(props.elevatorFields.map((field) => [field.key, ''])) as Record<string, string>,
    attachments: [] as File[],
    consent: false,
    'cf-turnstile-response': '',
    [props.honeypot]: '',
});

const errors = computed(() => form.errors as Record<string, string | undefined>);
const itemError = (index: number) =>
    errors.value[`items.${index}.quantity`] ?? errors.value[`items.${index}.product_id`] ?? errors.value[`items.${index}.notes`];
const attachmentError = computed(() => errors.value.attachments ?? Object.entries(errors.value).find(([key]) => key.startsWith('attachments.'))?.[1]);

// Anexos: até N arquivos (o servidor confere tipo e tamanho).
const fileInput = ref<HTMLInputElement | null>(null);
const addFiles = (event: Event) => {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    form.attachments = [...form.attachments, ...files].slice(0, props.maxAttachments);
    if (fileInput.value) fileInput.value.value = '';
};
const removeFile = (index: number) => form.attachments.splice(index, 1);

const turnstile = ref<InstanceType<typeof TurnstileWidget> | null>(null);

const submit = () => {
    form.transform((data) => ({
        ...data,
        consent: data.consent ? 1 : 0,
        items: quote.items.map((item) => ({ product_id: item.id, quantity: item.quantity, notes: item.notes })),
    })).post('/orcamento', {
        forceFormData: true,
        preserveScroll: (page) => Object.keys(page.props.errors ?? {}).length > 0,
        onSuccess: () => quote.clear(),
        onError: () => turnstile.value?.reset(),
    });
};

const inputClass = 'w-full border border-slate-300 bg-white px-3 py-2.5 text-base focus:border-brand';
const labelClass = 'mb-1 block text-sm font-bold';
const errorClass = 'mt-1 text-sm font-bold text-red-700';
</script>

<template>
    <Head title="Solicitar orçamento">
        <meta
            name="description"
            content="Monte a sua lista de produtos e peça um orçamento à Zeus Comandos. Respondemos por e-mail, telefone ou WhatsApp."
        />
    </Head>

    <SiteLayout
        title="Solicitar orçamento"
        description="Revise a lista, conte um pouco sobre o elevador e envie. Respondemos com valores e prazos."
        :breadcrumbs="[{ label: 'Orçamento' }]"
    >
        <form class="site-container grid gap-10 py-16 lg:grid-cols-[1fr_340px]" novalidate @submit.prevent="submit">
            <div class="space-y-10">
                <section aria-labelledby="itens-titulo">
                    <h2 id="itens-titulo" class="text-2xl font-black">Produtos</h2>

                    <p v-if="!quote.ready" class="mt-4 text-base text-mute">Carregando a sua lista…</p>
                    <div v-else-if="quote.items.length === 0" class="mt-4 border border-dashed border-slate-300 p-6 text-base text-mute">
                        Sua lista está vazia. Você pode
                        <Link href="/produtos" class="font-bold text-brand-dark underline">escolher produtos</Link>
                        ou enviar o pedido assim mesmo, descrevendo o que precisa nas observações.
                    </div>
                    <ul v-else class="mt-4 grid gap-3">
                        <li
                            v-for="(item, index) in quote.items"
                            :key="item.id"
                            class="grid gap-4 bg-white p-4 shadow-card sm:grid-cols-[80px_1fr_auto]"
                        >
                            <img :src="item.image" :alt="item.name" width="80" height="80" class="size-20 border border-slate-200 object-contain" />
                            <div class="min-w-0">
                                <Link :href="item.url" class="text-base font-bold hover:text-brand-dark">{{ item.name }}</Link>
                                <p v-if="item.sku" class="text-sm text-mute">Código: {{ item.sku }}</p>
                                <label :for="`obs-${item.id}`" class="sr-only">Observação sobre {{ item.name }}</label>
                                <input
                                    :id="`obs-${item.id}`"
                                    v-model="item.notes"
                                    type="text"
                                    maxlength="500"
                                    placeholder="Observação (opcional): modelo, tensão, aplicação…"
                                    :class="[inputClass, 'mt-2 py-2 text-sm']"
                                />
                                <p v-if="itemError(index)" :class="errorClass">{{ itemError(index) }}</p>
                            </div>
                            <div class="flex items-center gap-2 sm:flex-col sm:items-end">
                                <div class="flex items-center border border-slate-300" role="group" :aria-label="`Quantidade de ${item.name}`">
                                    <button
                                        type="button"
                                        class="grid size-10 place-items-center hover:bg-brand-soft"
                                        aria-label="Diminuir"
                                        @click="quote.setQuantity(item.id, item.quantity - 1)"
                                    >
                                        <Minus class="size-4" />
                                    </button>
                                    <input
                                        :value="item.quantity"
                                        type="number"
                                        min="1"
                                        max="9999"
                                        inputmode="numeric"
                                        class="h-10 w-16 border-x border-slate-300 text-center text-base"
                                        :aria-label="`Quantidade de ${item.name}`"
                                        @change="quote.setQuantity(item.id, Number(($event.target as HTMLInputElement).value))"
                                    />
                                    <button
                                        type="button"
                                        class="grid size-10 place-items-center hover:bg-brand-soft"
                                        aria-label="Aumentar"
                                        @click="quote.setQuantity(item.id, item.quantity + 1)"
                                    >
                                        <Plus class="size-4" />
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-sm font-bold text-red-700 hover:underline"
                                    @click="quote.remove(item.id)"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" />Remover<span class="sr-only"> {{ item.name }}</span>
                                </button>
                            </div>
                        </li>
                    </ul>
                    <Link v-if="quote.items.length" href="/produtos" class="mt-3 inline-block text-sm font-bold text-brand-dark hover:underline">
                        + Adicionar mais produtos
                    </Link>
                </section>

                <fieldset>
                    <legend class="text-2xl font-black">Dados do elevador <span class="text-base font-normal text-mute">(opcional)</span></legend>
                    <p class="mt-1 text-base text-mute">Ajudam a equipe a indicar o produto certo.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="field in elevatorFields" :key="field.key">
                            <label :for="`elevador-${field.key}`" :class="labelClass">{{ field.label }}</label>
                            <input :id="`elevador-${field.key}`" v-model="form.elevator[field.key]" type="text" maxlength="120" :class="inputClass" />
                        </div>
                    </div>
                    <div class="mt-4">
                        <label for="message" :class="labelClass">Observações</label>
                        <textarea id="message" v-model="form.message" rows="4" maxlength="5000" :class="inputClass" />
                        <p v-if="form.errors.message" :class="errorClass">{{ form.errors.message }}</p>
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="text-2xl font-black">Seus dados</legend>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" :class="labelClass">Nome *</label>
                            <input id="name" v-model="form.name" type="text" required autocomplete="name" maxlength="255" :class="inputClass" />
                            <p v-if="form.errors.name" :class="errorClass">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label for="company" :class="labelClass">Empresa</label>
                            <input id="company" v-model="form.company" type="text" autocomplete="organization" maxlength="255" :class="inputClass" />
                        </div>
                        <div>
                            <label for="email" :class="labelClass">E-mail *</label>
                            <input id="email" v-model="form.email" type="email" required autocomplete="email" maxlength="255" :class="inputClass" />
                            <p v-if="form.errors.email" :class="errorClass">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label for="phone" :class="labelClass">Telefone ou WhatsApp *</label>
                            <input
                                id="phone"
                                :value="form.phone"
                                type="tel"
                                required
                                autocomplete="tel-national"
                                inputmode="tel"
                                placeholder="(11) 99999-9999"
                                :class="inputClass"
                                @input="form.phone = maskPhone(($event.target as HTMLInputElement).value)"
                            />
                            <p v-if="form.errors.phone" :class="errorClass">{{ form.errors.phone }}</p>
                        </div>
                        <div>
                            <label for="document" :class="labelClass">CPF ou CNPJ</label>
                            <input
                                id="document"
                                :value="form.document"
                                type="text"
                                inputmode="numeric"
                                :class="inputClass"
                                @input="form.document = maskDocument(($event.target as HTMLInputElement).value)"
                            />
                            <p v-if="form.errors.document" :class="errorClass">{{ form.errors.document }}</p>
                        </div>
                        <div class="grid grid-cols-[1fr_96px] gap-3">
                            <div>
                                <label for="city" :class="labelClass">Cidade *</label>
                                <input
                                    id="city"
                                    v-model="form.city"
                                    type="text"
                                    required
                                    autocomplete="address-level2"
                                    maxlength="120"
                                    :class="inputClass"
                                />
                                <p v-if="form.errors.city" :class="errorClass">{{ form.errors.city }}</p>
                            </div>
                            <div>
                                <label for="state" :class="labelClass">UF *</label>
                                <select id="state" v-model="form.state" required autocomplete="address-level1" :class="inputClass">
                                    <option value="" disabled>—</option>
                                    <option v-for="uf in states" :key="uf" :value="uf">{{ uf }}</option>
                                </select>
                                <p v-if="form.errors.state" :class="errorClass">{{ form.errors.state }}</p>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <section aria-labelledby="anexos-titulo">
                    <h2 id="anexos-titulo" class="text-2xl font-black">
                        Fotos ou documentos <span class="text-base font-normal text-mute">(opcional)</span>
                    </h2>
                    <p class="mt-1 text-base text-mute">
                        Fotos da placa, do quadro ou um PDF. Até {{ maxAttachments }} arquivos de 5 MB (JPG, PNG, WebP ou PDF).
                    </p>
                    <ul v-if="form.attachments.length" class="mt-3 grid gap-2">
                        <li
                            v-for="(file, index) in form.attachments"
                            :key="`${file.name}-${index}`"
                            class="flex items-center gap-2 border border-slate-200 px-3 py-2 text-sm"
                        >
                            <Paperclip class="size-4 shrink-0 text-mute" aria-hidden="true" />
                            <span class="flex-1 truncate">{{ file.name }}</span>
                            <button
                                type="button"
                                class="grid size-8 place-items-center hover:bg-brand-soft"
                                :aria-label="`Remover ${file.name}`"
                                @click="removeFile(index)"
                            >
                                <X class="size-4" />
                            </button>
                        </li>
                    </ul>
                    <button
                        v-if="form.attachments.length < maxAttachments"
                        type="button"
                        class="mt-3 inline-flex items-center gap-2 border-2 border-brand-dark px-5 py-2 text-sm font-bold text-brand-dark hover:bg-brand-soft"
                        @click="fileInput?.click()"
                    >
                        <Paperclip class="size-4" aria-hidden="true" />Anexar arquivo
                    </button>
                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp,application/pdf"
                        multiple
                        class="sr-only"
                        tabindex="-1"
                        aria-hidden="true"
                        @change="addFiles"
                    />
                    <p v-if="attachmentError" :class="errorClass">{{ attachmentError }}</p>
                </section>

                <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                    <label :for="honeypot">Não preencha este campo</label>
                    <input :id="honeypot" v-model="form[honeypot]" type="text" tabindex="-1" autocomplete="off" />
                </div>

                <div class="space-y-4 border-t border-slate-200 pt-6">
                    <label for="consent" class="flex items-start gap-3 text-base">
                        <input id="consent" v-model="form.consent" type="checkbox" required class="mt-1 size-5 shrink-0 accent-brand-dark" />
                        <span>{{ consentText }}</span>
                    </label>
                    <p v-if="form.errors.consent" :class="errorClass">{{ form.errors.consent }}</p>

                    <TurnstileWidget v-if="turnstileSiteKey" ref="turnstile" v-model="form['cf-turnstile-response']" :site-key="turnstileSiteKey" />
                    <p v-if="errors.captcha" :class="errorClass">{{ errors.captcha }}</p>

                    <p v-if="Object.keys(form.errors).length" class="bg-red-50 p-3 text-base font-bold text-red-800" role="alert">
                        Confira os campos destacados e envie de novo.
                    </p>

                    <button type="submit" class="btn bg-brand-dark px-10 py-4 text-base hover:bg-ink disabled:opacity-60" :disabled="form.processing">
                        <Send class="size-5" aria-hidden="true" />{{ form.processing ? 'Enviando…' : 'Enviar pedido de orçamento' }}
                    </button>
                </div>
            </div>

            <aside class="h-fit space-y-6 bg-brand-soft p-6 lg:sticky lg:top-6">
                <h2 class="text-xl font-black">Como funciona</h2>
                <ol class="space-y-4 text-base">
                    <li class="flex gap-3">
                        <span class="grid size-8 shrink-0 place-items-center bg-brand-dark font-bold text-white">1</span>
                        Monte a lista com os produtos e as quantidades.
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-8 shrink-0 place-items-center bg-brand-dark font-bold text-white">2</span>
                        Envie o pedido e receba o número de protocolo por e-mail.
                    </li>
                    <li class="flex gap-3">
                        <span class="grid size-8 shrink-0 place-items-center bg-brand-dark font-bold text-white">3</span>
                        A equipe comercial responde com valores e prazos.
                    </li>
                </ol>
                <p class="text-sm text-mute">Sem compromisso: o site não faz cobrança nem pagamento.</p>
                <a
                    v-if="whatsappLink()"
                    :href="whatsappLink('Olá! Gostaria de um orçamento.') ?? undefined"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex w-full items-center justify-center gap-2 border-2 border-emerald-700 bg-white px-5 py-2.5 text-sm font-bold text-emerald-800 hover:bg-emerald-50"
                >
                    <MessageCircle class="size-5" aria-hidden="true" />Prefere o WhatsApp?
                </a>
            </aside>
        </form>
    </SiteLayout>
</template>
