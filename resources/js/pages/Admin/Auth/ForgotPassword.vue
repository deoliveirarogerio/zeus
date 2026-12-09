<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/ui/InputError.vue';
import { Label } from '@/components/ui/label';
import AdminAuthLayout from '@/layouts/AdminAuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{ status?: string }>();

const form = useForm({ email: '' });

const submit = () => form.post(route('password.email'));
</script>

<template>
    <Head title="Esqueci a senha" />

    <AdminAuthLayout title="Esqueci a senha" description="Enviaremos um link para você criar uma nova senha.">
        <p v-if="status" class="mb-4 border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800" role="status">{{ status }}</p>

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="email">E-mail</Label>
                <Input id="email" v-model="form.email" type="email" required autofocus autocomplete="email" />
                <InputError :message="form.errors.email" />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="animate-spin" />
                Enviar link
            </Button>

            <Link :href="route('admin.login')" class="text-center text-sm text-brand-dark underline-offset-4 hover:underline"
                >Voltar para o login</Link
            >
        </form>
    </AdminAuthLayout>
</template>
