<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: editProfile(),
    },
    {
        title: 'Security',
        href: editSecurity(),
    },
    {
        title: 'Appearance',
        href: editAppearance(),
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="page stagger">
        <div class="page-head">
            <Heading
                title="Settings"
                description="Profile, password and appearance"
            />
        </div>

        <nav class="seg self-start" role="radiogroup" aria-label="Settings">
            <Link
                v-for="item in sidebarNavItems"
                :key="toUrl(item.href)"
                :href="item.href"
                role="radio"
                class="seg-item press"
                :aria-checked="isCurrentOrParentUrl(item.href)"
            >
                {{ item.title }}
            </Link>
        </nav>

        <div class="raised w-full max-w-2xl">
            <div class="well space-y-10 p-5 md:p-6">
                <slot />
            </div>
        </div>
    </div>
</template>
