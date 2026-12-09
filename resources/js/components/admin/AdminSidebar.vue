<script setup lang="ts">
import AdminLogo from '@/components/admin/AdminLogo.vue';
import AdminUserMenu from '@/components/admin/AdminUserMenu.vue';
import { adminNav } from '@/components/admin/adminNav';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage<SharedData>();

const items = computed(() =>
    adminNav.filter((item) => route().has(item.routeName) && (!item.module || page.props.auth.modules.includes(item.module))),
);

// Item ativo: a rota atual começa com o prefixo do item (ex.: admin.users.*).
const isActive = (routeName: string) => {
    const prefix = routeName.replace(/\.(index|edit)$/, '');
    return routeName === 'admin.dashboard' ? route().current('admin.dashboard') : route().current(`${prefix}*`);
};
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader class="bg-white">
            <Link :href="route('admin.dashboard')" class="flex h-12 items-center px-2" aria-label="Ir para o painel">
                <AdminLogo class="h-9 w-auto group-data-[collapsible=icon]:hidden" />
                <span class="hidden text-lg font-black text-brand group-data-[collapsible=icon]:block">Z</span>
            </Link>
        </SidebarHeader>

        <SidebarContent>
            <SidebarGroup>
                <SidebarMenu>
                    <SidebarMenuItem v-for="item in items" :key="item.routeName">
                        <SidebarMenuButton as-child :is-active="isActive(item.routeName)" :tooltip="item.title">
                            <Link :href="route(item.routeName)">
                                <component :is="item.icon" />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child tooltip="Ver o site">
                        <a :href="route('home')" target="_blank" rel="noopener">
                            <ExternalLink />
                            <span>Ver o site</span>
                        </a>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <AdminUserMenu />
        </SidebarFooter>
    </Sidebar>
</template>
