<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Files, LayoutGrid, Link2 } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as filesIndex } from '@/routes/files';
import { index as shareLinksIndex } from '@/routes/share-links';
import { navigationPrefetch } from '@/lib/prefetch';
import type { NavGroup } from '@/types';

const navGroups: NavGroup[] = [
    {
        title: 'Overview',
        items: [{ title: 'Dashboard', href: dashboard(), icon: LayoutGrid }],
    },
    {
        title: 'Storage',
        items: [
            { title: 'Files', href: filesIndex(), icon: Files },
            { title: 'Share links', href: shareLinksIndex(), icon: Link2 },
        ],
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader class="p-0">
            <Link
                :href="dashboard()"
                :prefetch="navigationPrefetch"
                class="press flex h-10 items-center gap-2 overflow-hidden rounded-lg px-2"
            >
                <AppLogo />
            </Link>
        </SidebarHeader>

        <SidebarContent class="gap-0 overflow-x-hidden">
            <NavMain :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter class="p-0">
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
