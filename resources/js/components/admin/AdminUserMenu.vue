<script setup lang="ts">
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, KeyRound, LogOut, UserRound } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user!);
const initials = computed(() =>
    user.value.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join(''),
);
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton size="lg" class="data-[state=open]:bg-sidebar-accent">
                        <span class="flex size-8 shrink-0 items-center justify-center bg-brand text-xs font-bold text-white" aria-hidden="true">
                            {{ initials }}
                        </span>
                        <span class="grid flex-1 text-left text-sm leading-tight">
                            <span class="truncate font-bold">{{ user.name }}</span>
                            <span class="truncate text-xs opacity-70">{{ user.role_label }}</span>
                        </span>
                        <ChevronsUpDown class="ml-auto size-4" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent class="w-[--radix-dropdown-menu-trigger-width] min-w-56" side="top" align="end" :side-offset="4">
                    <DropdownMenuLabel class="font-normal">
                        <span class="block truncate font-bold">{{ user.name }}</span>
                        <span class="block truncate text-xs text-muted-foreground">{{ user.email }}</span>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child>
                        <Link :href="route('admin.profile.edit')" class="w-full"><UserRound class="mr-2 size-4" />Minha conta</Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem as-child>
                        <Link :href="route('admin.password.edit')" class="w-full"><KeyRound class="mr-2 size-4" />Alterar senha</Link>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child>
                        <Link :href="route('admin.logout')" method="post" as="button" class="w-full"><LogOut class="mr-2 size-4" />Sair</Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
