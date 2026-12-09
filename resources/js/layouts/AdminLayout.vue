<script setup lang="ts">
import AdminSidebar from '@/components/admin/AdminSidebar.vue';
import FlashMessages from '@/components/admin/FlashMessages.vue';
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import { Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItemType[] }>(), {
    breadcrumbs: () => [],
});

// Lembra se a barra lateral estava recolhida.
const sidebarOpen = ref(true);
onMounted(() => (sidebarOpen.value = localStorage.getItem('admin-sidebar') !== 'false'));
const onSidebarChange = (open: boolean) => {
    sidebarOpen.value = open;
    localStorage.setItem('admin-sidebar', String(open));
};
</script>

<template>
    <SidebarProvider :open="sidebarOpen" @update:open="onSidebarChange">
        <AdminSidebar />
        <SidebarInset class="bg-muted/40 text-foreground">
            <header class="flex h-14 shrink-0 items-center gap-3 border-b bg-white px-4">
                <SidebarTrigger class="-ml-1" aria-label="Recolher ou expandir o menu" />
                <Breadcrumb v-if="breadcrumbs.length">
                    <BreadcrumbList>
                        <template v-for="(item, index) in breadcrumbs" :key="index">
                            <BreadcrumbItem>
                                <BreadcrumbPage v-if="index === breadcrumbs.length - 1 || !item.href">{{ item.title }}</BreadcrumbPage>
                                <BreadcrumbLink v-else as-child>
                                    <Link :href="item.href">{{ item.title }}</Link>
                                </BreadcrumbLink>
                            </BreadcrumbItem>
                            <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" />
                        </template>
                    </BreadcrumbList>
                </Breadcrumb>
            </header>
            <main class="flex-1 p-4 md:p-6 lg:p-8">
                <FlashMessages />
                <slot />
            </main>
        </SidebarInset>
    </SidebarProvider>
</template>
