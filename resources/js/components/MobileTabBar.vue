<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Files, LayoutGrid, Link2, Settings } from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { navigationPrefetch } from '@/lib/prefetch';
import { dashboard } from '@/routes';
import { index as filesIndex } from '@/routes/files';
import { edit as editProfile } from '@/routes/profile';
import { index as shareLinksIndex } from '@/routes/share-links';

const { isCurrentOrParentUrl } = useCurrentUrl();

const tabs = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    { title: 'Files', href: filesIndex(), icon: Files },
    { title: 'Links', href: shareLinksIndex(), icon: Link2 },
    { title: 'Settings', href: editProfile(), icon: Settings },
];
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-30 flex border-t border-line bg-sidebar/95 px-2 pt-1 pb-[max(4px,env(safe-area-inset-bottom))] backdrop-blur-md md:hidden"
        aria-label="Main"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.title"
            :href="tab.href"
            :prefetch="navigationPrefetch"
            class="press flex min-h-11 flex-1 flex-col items-center justify-center gap-0.5 rounded-lg text-[11px]"
            :class="
                isCurrentOrParentUrl(tab.href)
                    ? 'font-medium text-ink'
                    : 'text-ink-2'
            "
        >
            <component
                :is="tab.icon"
                class="size-4"
                :class="{ 'text-brand': isCurrentOrParentUrl(tab.href) }"
            />
            {{ tab.title }}
        </Link>
    </nav>
</template>
