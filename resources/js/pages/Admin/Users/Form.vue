<script setup lang="ts">
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { Option } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    user: { id: number; name: string; email: string; role: string; active: boolean } | null;
    roles: Option[];
}>();

const isEditing = computed(() => props.user !== null);
const title = computed(() => (isEditing.value ? 'Editar usuário' : 'Novo usuário'));

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    role: props.user?.role ?? 'editor',
    active: props.user?.active ?? true,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    if (props.user) {
        form.put(route('admin.users.update', props.user.id));
    } else {
        form.post(route('admin.users.store'));
    }
};
</script>

<template>
    <Head :title="title" />

    <AdminLayout :breadcrumbs="[{ title: 'Usuários', href: route('admin.users.index') }, { title }]">
        <PageHeader :title="title" />

        <form class="max-w-xl space-y-5 border bg-white p-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input id="name" v-model="form.name" required autocomplete="off" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">E-mail</Label>
                <Input id="email" v-model="form.email" type="email" required autocomplete="off" />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="role">Perfil</Label>
                <NativeSelect id="role" v-model="form.role">
                    <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                </NativeSelect>
                <p class="text-xs text-mute">Administrador: tudo. Editor: blog, páginas e downloads. Comercial: orçamentos e produtos.</p>
                <InputError :message="form.errors.role" />
            </div>

            <div class="grid gap-2">
                <Label for="active" class="flex items-center gap-2 font-normal">
                    <Checkbox id="active" v-model:checked="form.active" />
                    Usuário ativo (pode entrar no painel)
                </Label>
                <InputError :message="form.errors.active" />
            </div>

            <fieldset class="space-y-4 border-t pt-5">
                <legend class="text-sm font-bold">{{ isEditing ? 'Trocar senha (opcional)' : 'Senha' }}</legend>
                <div class="grid gap-2">
                    <Label for="password">Senha</Label>
                    <Input id="password" v-model="form.password" type="password" :required="!isEditing" autocomplete="new-password" />
                    <InputError :message="form.errors.password" />
                </div>
                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirme a senha</Label>
                    <Input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        :required="!isEditing"
                        autocomplete="new-password"
                    />
                </div>
            </fieldset>

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">Salvar</Button>
                <Button variant="outline" as-child>
                    <Link :href="route('admin.users.index')">Cancelar</Link>
                </Button>
            </div>
        </form>
    </AdminLayout>
</template>
