<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SiteSettings } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps<{ settings: SiteSettings }>();

const form = useForm<SiteSettings>(structuredClone(props.settings));

const errors = form.errors as Record<string, string | undefined>;

const submit = () => form.put(route('admin.settings.update'), { preserveScroll: true });

const socialNetworks = [
    { key: 'facebook', label: 'Facebook' },
    { key: 'instagram', label: 'Instagram' },
    { key: 'linkedin', label: 'LinkedIn' },
    { key: 'youtube', label: 'YouTube' },
    { key: 'x', label: 'X (Twitter)' },
] as const;
</script>

<template>
    <Head title="Configurações" />

    <AdminLayout :breadcrumbs="[{ title: 'Configurações' }]">
        <PageHeader title="Configurações do site" description="Dados exibidos no topo, rodapé, contato flutuante e dados estruturados." />

        <form class="max-w-3xl space-y-6" @submit.prevent="submit">
            <section class="space-y-4 border bg-white p-6">
                <h2 class="font-bold">Empresa</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="company-name">Nome da empresa</Label>
                        <Input id="company-name" v-model="form.company.name" required />
                        <InputError :message="errors['company.name']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="company-brand">Marca</Label>
                        <Input id="company-brand" v-model="form.company.brand" required />
                        <InputError :message="errors['company.brand']" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="company-tagline">Frase de apresentação (rodapé)</Label>
                        <Input id="company-tagline" v-model="form.company.tagline" />
                        <InputError :message="errors['company.tagline']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="company-document">CNPJ</Label>
                        <Input id="company-document" v-model="form.company.document" placeholder="00.000.000/0000-00" />
                        <InputError :message="errors['company.document']" />
                    </div>
                </div>
            </section>

            <section class="space-y-4 border bg-white p-6">
                <h2 class="font-bold">Contato</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="contact-email">E-mail</Label>
                        <Input id="contact-email" v-model="form.contact.email" type="email" />
                        <InputError :message="errors['contact.email']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-whatsapp">WhatsApp (com DDI e DDD)</Label>
                        <Input id="contact-whatsapp" v-model="form.contact.whatsapp" inputmode="tel" placeholder="55 11 99999-9999" />
                        <InputError :message="errors['contact.whatsapp']" />
                    </div>
                </div>
                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">Telefones</legend>
                    <div v-for="(_, index) in form.contact.phones" :key="index" class="flex gap-2">
                        <Input v-model="form.contact.phones[index]" :aria-label="`Telefone ${index + 1}`" placeholder="(11) 0000-0000" />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            :aria-label="`Remover telefone ${index + 1}`"
                            @click="form.contact.phones.splice(index, 1)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                    <InputError :message="errors['contact.phones']" />
                    <div>
                        <Button v-if="form.contact.phones.length < 4" type="button" variant="outline" size="sm" @click="form.contact.phones.push('')">
                            <Plus />Adicionar telefone
                        </Button>
                    </div>
                </fieldset>
            </section>

            <section class="space-y-4 border bg-white p-6">
                <h2 class="font-bold">Endereço</h2>
                <div class="grid gap-4 sm:grid-cols-6">
                    <div class="grid gap-2 sm:col-span-4">
                        <Label for="address-street">Logradouro e número</Label>
                        <Input id="address-street" v-model="form.address.street" />
                        <InputError :message="errors['address.street']" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="address-zip">CEP</Label>
                        <Input id="address-zip" v-model="form.address.zip" />
                        <InputError :message="errors['address.zip']" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="address-district">Bairro</Label>
                        <Input id="address-district" v-model="form.address.district" />
                    </div>
                    <div class="grid gap-2 sm:col-span-3">
                        <Label for="address-city">Cidade</Label>
                        <Input id="address-city" v-model="form.address.city" />
                    </div>
                    <div class="grid gap-2 sm:col-span-1">
                        <Label for="address-state">UF</Label>
                        <Input id="address-state" v-model="form.address.state" maxlength="2" class="uppercase" />
                        <InputError :message="errors['address.state']" />
                    </div>
                </div>
            </section>

            <section class="space-y-4 border bg-white p-6">
                <h2 class="font-bold">Redes sociais</h2>
                <p class="text-sm text-mute">Deixe em branco a rede que não deve aparecer no site.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div v-for="network in socialNetworks" :key="network.key" class="grid gap-2">
                        <Label :for="`social-${network.key}`">{{ network.label }}</Label>
                        <Input :id="`social-${network.key}`" v-model="form.social[network.key]" type="url" placeholder="https://" />
                        <InputError :message="errors[`social.${network.key}`]" />
                    </div>
                </div>
            </section>

            <Button type="submit" :disabled="form.processing">Salvar configurações</Button>
        </form>
    </AdminLayout>
</template>
