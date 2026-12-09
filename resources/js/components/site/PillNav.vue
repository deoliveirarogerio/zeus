<script setup lang="ts">
import { isActivePath, siteNav } from '@/components/site/siteNav';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, Search } from 'lucide-vue-next';

/**
 * Menu em pílula branca sobreposto ao topo do hero (desktop) e menu retrátil (celular).
 * Deve ficar dentro de um contêiner `relative` no início do hero/banner.
 */
defineProps<{ mobileOpen: boolean }>();

const page = usePage<SharedData>();
</script>

<template>
    <div class="absolute inset-x-0 top-0 z-40 -translate-y-1/2 px-4">
        <nav
            class="mx-auto hidden max-w-7xl items-center justify-between rounded-full bg-white px-10 py-3 shadow-pill lg:flex"
            aria-label="Principal"
        >
            <ul class="flex items-center gap-9 text-[13px] font-bold">
                <li v-for="item in siteNav" :key="item.href" class="group relative">
                    <Link
                        :href="item.href"
                        :class="['inline-flex items-center', isActivePath(page.url, item.href) ? 'text-brand' : 'hover:text-brand']"
                        :aria-current="isActivePath(page.url, item.href) ? 'page' : undefined"
                    >
                        {{ item.label }}
                        <ChevronDown v-if="item.hasCategories" class="size-4" :stroke-width="1.5" aria-hidden="true" />
                    </Link>

                    <!-- Submenu de categorias (aparece no hover e no foco do teclado). -->
                    <ul
                        v-if="item.hasCategories && page.props.navCategories.length"
                        class="invisible absolute left-0 top-full z-30 min-w-56 pt-4 opacity-0 transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
                    >
                        <li class="bg-white py-2 shadow-card">
                            <Link
                                v-for="category in page.props.navCategories"
                                :key="category.href"
                                :href="category.href"
                                class="block px-5 py-2 font-normal hover:bg-brand-soft hover:text-brand-dark"
                            >
                                {{ category.name }}
                            </Link>
                        </li>
                    </ul>
                </li>
            </ul>
            <Link href="/busca" aria-label="Buscar" class="text-brand"><Search class="size-5" :stroke-width="1.75" /></Link>
        </nav>
    </div>

    <nav v-show="mobileOpen" id="menu-movel" class="absolute inset-x-0 top-0 z-30 bg-white px-4 py-3 shadow-pill lg:hidden" aria-label="Menu móvel">
        <ul class="grid gap-1 text-sm font-bold">
            <li v-for="item in siteNav" :key="item.href">
                <Link
                    :href="item.href"
                    :class="['block px-3 py-3', isActivePath(page.url, item.href) ? 'text-brand' : 'hover:text-brand']"
                    :aria-current="isActivePath(page.url, item.href) ? 'page' : undefined"
                >
                    {{ item.label }}
                </Link>
                <ul v-if="item.hasCategories && page.props.navCategories.length" class="mb-2 ml-3 border-l border-brand-soft">
                    <li v-for="category in page.props.navCategories" :key="category.href">
                        <Link :href="category.href" class="block px-3 py-2 font-normal text-mute hover:text-brand">{{ category.name }}</Link>
                    </li>
                </ul>
            </li>
            <li>
                <Link href="/busca" class="flex items-center gap-2 px-3 py-3 hover:text-brand"
                    ><Search class="size-4" :stroke-width="1.75" />Buscar</Link
                >
            </li>
        </ul>
    </nav>
</template>
