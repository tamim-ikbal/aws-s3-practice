<script setup lang="ts">
import type { LinkComponentBaseProps, Method } from '@inertiajs/core';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { navigationPrefetch } from '@/lib/prefetch';

type Props = {
    href: LinkComponentBaseProps['href'];
    tabindex?: number;
    method?: Method;
    as?: string;
};

const props = defineProps<Props>();

const isGetLink = computed(() => {
    const hrefMethod =
        typeof props.href === 'object' ? props.href.method : undefined;

    return (props.method ?? hrefMethod ?? 'get') === 'get';
});
</script>

<template>
    <Link
        :href="href"
        :tabindex="tabindex"
        :method="method"
        :as="as"
        :prefetch="isGetLink ? navigationPrefetch : false"
        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
    >
        <slot />
    </Link>
</template>
