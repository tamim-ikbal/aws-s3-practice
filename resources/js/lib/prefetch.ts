import type { LinkPrefetchOption } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';

/**
 * Prefetch main navigation targets when the pointer rests on a link (75ms)
 * and again on mousedown, so the page is usually ready before the click ends.
 */
export const navigationPrefetch: LinkPrefetchOption[] = ['hover', 'click'];

/**
 * Prefetched pages are cached for 30 seconds. Any change (upload, delete,
 * extend...) clears that cache so no navigation shows stale numbers.
 */
export function flushPrefetchCacheOnMutations(): void {
    router.on('before', (event) => {
        if (event.detail.visit.method !== 'get') {
            router.flushAll();
        }
    });
}
