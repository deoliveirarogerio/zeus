<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminAuthLayout from '@/layouts/AdminAuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{ status?: string }>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('admin.login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Entrar no painel" />

    <AdminAuthLayout title="Entrar no painel" description="Informe seu e-mail e senha de acesso.">
        <p v-if="status" class="mb-4 border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800" role="status">{{ status }}</p>

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="email">E-mail</Label>
                <Input id="email" v-model="form.email" type="email" required autofocus autocomplete="email" />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Senha</Label>
                    <Link :href="route('password.request')" class="text-sm text-brand-dark underline-offset-4 hover:underline">Esqueci a senha</Link>
                </div>
                <Input id="password" v-model="form.password" type="password" required autocomplete="current-password" />
                <InputError :message="form.errors.password" />
            </div>

            <Label for="remember" class="flex items-center gap-2 font-normal">
                <Checkbox id="remember" v-model:checked="form.remember" />
                Manter conectado
            </Label>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="animate-spin" />
                Entrar
            </Button>
        </form>
    </AdminAuthLayout>
</template>
