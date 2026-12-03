<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-14 shrink-0 items-center justify-between gap-2 border-b border-line bg-bg/90 px-3 backdrop-blur-md md:rounded-t-xl md:px-4"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="size-8" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <span class="vdivider" />
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <ThemeToggle />
    </header>
</template>
