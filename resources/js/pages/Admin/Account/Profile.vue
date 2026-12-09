<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';

const user = usePage<SharedData>().props.auth.user!;

const form = useForm({
    name: user.name,
    email: user.email,
});

const submit = () => form.patch(route('admin.profile.update'), { preserveScroll: true });
</script>

<template>
    <Head title="Minha conta" />

    <AdminLayout :breadcrumbs="[{ title: 'Minha conta' }]">
        <PageHeader title="Minha conta" :description="`Perfil: ${user.role_label}`" />

        <form class="max-w-xl space-y-5 border bg-white p-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input id="name" v-model="form.name" required autocomplete="name" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">E-mail</Label>
                <Input id="email" v-model="form.email" type="email" required autocomplete="email" />
                <InputError :message="form.errors.email" />
            </div>

            <Button type="submit" :disabled="form.processing">Salvar</Button>
        </form>
    </AdminLayout>
</template>
