<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download, FileText } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { formatBytes, formatDateTime } from '@/lib/format';
import { download } from '@/routes/shared';

defineOptions({
    layout: {
        title: 'Shared file',
        description: 'Someone shared a file with you',
    },
});

defineProps<{
    token: string;
    isExpired: boolean;
    expiresAt: string;
    file: { name: string; size: number; mime_type: string | null } | null;
}>();
</script>

<template>
    <Head title="Shared file" />

    <div v-if="isExpired || !file" class="space-y-1 text-center">
        <p class="flex items-center justify-center gap-2 font-medium text-ink">
            <span class="swatch s-neutral" aria-hidden="true" />
            This link has expired
        </p>
        <p class="text-[13px] text-ink-2">
            Ask the person who shared it to extend it or send a new one.
        </p>
    </div>

    <div v-else class="space-y-5">
        <div class="flex items-center gap-3">
            <span class="tile size-9 shrink-0 rounded-[10px]">
                <FileText class="size-4" />
            </span>
            <div class="min-w-0">
                <p class="truncate font-medium text-ink" :title="file.name">
                    {{ file.name }}
                </p>
                <p class="text-xs text-ink-2">
                    <span class="num">{{ formatBytes(file.size) }}</span> ·
                    Available until {{ formatDateTime(expiresAt) }}
                </p>
            </div>
        </div>

        <Button as-child class="w-full">
            <a :href="download.url(token)"><Download /> Download</a>
        </Button>
    </div>
</template>
