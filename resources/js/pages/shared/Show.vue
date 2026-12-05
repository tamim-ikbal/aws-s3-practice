<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    Download,
    FileArchive,
    FileAudio,
    FileImage,
    FileText,
    FileVideo,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CountdownRing from '@/components/CountdownRing.vue';
import { Button } from '@/components/ui/button';
import { useNow } from '@/composables/useNow';
import { formatBytes, formatClock, formatDateTime } from '@/lib/format';
import { download, preview } from '@/routes/shared';

defineOptions({
    layout: {
        title: 'Shared file',
        description: 'Someone shared a file with you',
    },
});

type PreviewKind = 'image' | 'video' | 'audio' | 'pdf';

const props = defineProps<{
    token: string;
    isExpired: boolean;
    sharedAt: string | null;
    expiresAt: string;
    file: {
        name: string;
        size: number;
        mime_type: string | null;
        preview_kind: PreviewKind | null;
        download_count: number;
    } | null;
}>();

/** Flips to true the moment the countdown reaches zero while the page is open. */
const expiredWhileOpen = ref(false);
const isLeaving = ref(false);
const previewFailed = ref(false);
const now = useNow();
const remainingMs = computed(() =>
    Math.max(0, new Date(props.expiresAt).getTime() - now.value),
);

const showFile = computed(
    () => !props.isExpired && props.file !== null && !expiredWhileOpen.value,
);

const fileIcon = computed(() => {
    const mimeType = props.file?.mime_type ?? '';

    if (mimeType.startsWith('image/')) {
        return FileImage;
    }

    if (mimeType.startsWith('video/')) {
        return FileVideo;
    }

    if (mimeType.startsWith('audio/')) {
        return FileAudio;
    }

    if (/zip|tar|rar|7z|gzip/.test(mimeType)) {
        return FileArchive;
    }

    return FileText;
});

function onExpired(): void {
    isLeaving.value = true;
    setTimeout(() => (expiredWhileOpen.value = true), 650);
}
</script>

<template>
    <Head :title="showFile && file ? file.name : 'Shared file'" />

    <div v-if="!showFile" class="pop-in space-y-1 text-center">
        <p class="flex items-center justify-center gap-2 font-medium text-ink">
            <span class="swatch s-neutral" aria-hidden="true" />
            This link has expired
        </p>
        <p class="text-[13px] text-ink-2">
            Ask the person who shared it to extend it or send a new one.
        </p>
    </div>

    <div
        v-else-if="file"
        class="space-y-5"
        :class="{ 'expire-out': isLeaving }"
    >
        <div v-if="file.preview_kind && !previewFailed" class="preview-frame">
            <img
                v-if="file.preview_kind === 'image'"
                :src="preview.url(token)"
                :alt="file.name"
                @error="previewFailed = true"
            />
            <video
                v-else-if="file.preview_kind === 'video'"
                :src="preview.url(token)"
                controls
                playsinline
                preload="metadata"
                @error="previewFailed = true"
            />
            <div v-else-if="file.preview_kind === 'audio'" class="p-4">
                <audio
                    :src="preview.url(token)"
                    controls
                    preload="metadata"
                    class="w-full"
                    @error="previewFailed = true"
                />
            </div>
            <iframe
                v-else-if="file.preview_kind === 'pdf'"
                :src="preview.url(token)"
                :title="file.name"
            />
        </div>

        <div class="flex items-center gap-3">
            <span class="tile size-9 shrink-0 rounded-[10px]">
                <component :is="fileIcon" class="size-4" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate font-medium text-ink" :title="file.name">
                    {{ file.name }}
                </p>
                <p class="text-xs text-ink-2">
                    <span class="num">{{ formatBytes(file.size) }}</span>
                    <template v-if="file.download_count > 0">
                        ·
                        <span class="num">{{
                            file.download_count.toLocaleString()
                        }}</span>
                        {{
                            file.download_count === 1 ? 'download' : 'downloads'
                        }}
                    </template>
                </p>
            </div>
        </div>

        <div class="well flex items-center gap-4 p-4">
            <div>
                <CountdownRing
                    :starts-at="sharedAt"
                    :ends-at="expiresAt"
                    :size="72"
                    :stroke="5"
                    :show-label="false"
                    @expired="onExpired"
                />
            </div>
            <div class="min-w-0">
                <p class="text-xs text-ink-2">This link disappears in</p>
                <p class="num text-xl font-medium tracking-tight text-ink">
                    {{ formatClock(remainingMs) }}
                </p>
                <p class="text-xs text-ink-3">
                    {{ formatDateTime(expiresAt) }}
                </p>
            </div>
        </div>

        <Button as-child class="w-full">
            <a :href="download.url(token)"><Download /> Download</a>
        </Button>
    </div>
</template>
