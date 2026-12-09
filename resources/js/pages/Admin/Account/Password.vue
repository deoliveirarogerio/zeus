<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put(route('admin.password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Alterar senha" />

    <AdminLayout :breadcrumbs="[{ title: 'Minha conta', href: route('admin.profile.edit') }, { title: 'Alterar senha' }]">
        <PageHeader title="Alterar senha" description="Use uma senha longa e exclusiva para este painel." />

        <form class="max-w-xl space-y-5 border bg-white p-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="current_password">Senha atual</Label>
                <Input id="current_password" v-model="form.current_password" type="password" required autocomplete="current-password" />
                <InputError :message="form.errors.current_password" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Nova senha</Label>
                <Input id="password" v-model="form.password" type="password" required autocomplete="new-password" />
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirme a nova senha</Label>
                <Input id="password_confirmation" v-model="form.password_confirmation" type="password" required autocomplete="new-password" />
            </div>

            <Button type="submit" :disabled="form.processing">Alterar senha</Button>
        </form>
    </AdminLayout>
</template>
