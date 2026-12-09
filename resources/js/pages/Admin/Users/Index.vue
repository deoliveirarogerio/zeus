<script setup lang="ts">
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import NativeSelect from '@/components/ui/NativeSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { Option, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    active: boolean;
    last_login_at: string | null;
    can_delete: boolean;
}

const props = defineProps<{
    users: Paginated<UserRow>;
    filters: { q?: string; role?: string; status?: string };
    roles: Option[];
}>();

const filters = reactive({
    q: props.filters.q ?? '',
    role: props.filters.role ?? '',
    status: props.filters.status ?? '',
});

watchDebounced(
    filters,
    () => {
        const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''));
        router.get(route('admin.users.index'), query, { preserveState: true, preserveScroll: true, replace: true });
    },
    { debounce: 300 },
);

const toDelete = ref<UserRow | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

const askDelete = (user: UserRow) => {
    toDelete.value = user;
    confirmOpen.value = true;
};

const destroy = () => {
    if (!toDelete.value) return;
    router.delete(route('admin.users.destroy', toDelete.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            confirmOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Usuários" />

    <AdminLayout :breadcrumbs="[{ title: 'Usuários' }]">
        <PageHeader title="Usuários" description="Quem acessa o painel e com qual perfil.">
            <template #actions>
                <Button as-child>
                    <Link :href="route('admin.users.create')"><Plus />Novo usuário</Link>
                </Button>
            </template>
        </PageHeader>

        <div class="mb-4 grid gap-3 sm:grid-cols-[1fr_200px_200px]">
            <Input v-model="filters.q" type="search" placeholder="Buscar por nome ou e-mail" aria-label="Buscar usuários" />
            <NativeSelect v-model="filters.role" aria-label="Filtrar por perfil">
                <option value="">Todos os perfis</option>
                <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
            </NativeSelect>
            <NativeSelect v-model="filters.status" aria-label="Filtrar por situação">
                <option value="">Todas as situações</option>
                <option value="active">Ativos</option>
                <option value="inactive">Inativos</option>
            </NativeSelect>
        </div>

        <div class="overflow-x-auto border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/60 text-xs uppercase tracking-wide text-mute">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-bold">Nome</th>
                        <th scope="col" class="px-4 py-3 font-bold">Perfil</th>
                        <th scope="col" class="px-4 py-3 font-bold">Situação</th>
                        <th scope="col" class="hidden px-4 py-3 font-bold md:table-cell">Último acesso</th>
                        <th scope="col" class="px-4 py-3 text-right font-bold"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="user in users.data" :key="user.id" class="border-b last:border-0 hover:bg-muted/30">
                        <td class="px-4 py-3">
                            <span class="block font-bold text-ink">{{ user.name }}</span>
                            <span class="block text-xs text-mute">{{ user.email }}</span>
                        </td>
                        <td class="px-4 py-3">{{ user.role_label }}</td>
                        <td class="px-4 py-3">
                            <span
                                :class="[
                                    'inline-block px-2 py-0.5 text-xs font-bold',
                                    user.active ? 'bg-emerald-50 text-emerald-800' : 'bg-muted text-mute',
                                ]"
                            >
                                {{ user.active ? 'Ativo' : 'Inativo' }}
                            </span>
                        </td>
                        <td class="hidden px-4 py-3 text-mute md:table-cell">{{ user.last_login_at ?? 'Nunca' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button variant="ghost" size="icon" as-child>
                                    <Link :href="route('admin.users.edit', user.id)" :aria-label="`Editar ${user.name}`"><Pencil /></Link>
                                </Button>
                                <Button
                                    v-if="user.can_delete"
                                    variant="ghost"
                                    size="icon"
                                    class="text-destructive hover:text-destructive"
                                    :aria-label="`Excluir ${user.name}`"
                                    @click="askDelete(user)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-mute">Nenhum usuário encontrado.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />

        <ConfirmDialog
            v-model:open="confirmOpen"
            :processing="deleting"
            :description="`O usuário ${toDelete?.name} perderá o acesso ao painel. Esta ação não pode ser desfeita.`"
            @confirm="destroy"
        />
    </AdminLayout>
</template>
