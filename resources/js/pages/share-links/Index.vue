<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Copy, Link2, Trash2 } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import ShareLinkController from '@/actions/App/Http/Controllers/ShareLinks/ShareLinkController';
import CountdownRing from '@/components/CountdownRing.vue';
import DurationSelect from '@/components/DurationSelect.vue';
import Heading from '@/components/Heading.vue';
import Sparkline from '@/components/Sparkline.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatBytes, formatDateTime, formatRelative } from '@/lib/format';
import { index } from '@/routes/share-links';
import type { DurationOption, ShareLinkRow } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Share links', href: index() }],
    },
});

const props = defineProps<{
    shareLinks: ShareLinkRow[];
    durations: DurationOption[];
}>();

type StatusFilter = 'all' | 'active' | 'expired';

const statusFilter = ref<StatusFilter>('all');
const extendDurations = reactive<Record<number, string>>({});

const tabs = computed(() => [
    { value: 'all' as const, label: 'All', count: props.shareLinks.length },
    {
        value: 'active' as const,
        label: 'Active',
        count: props.shareLinks.filter((link) => !link.is_expired).length,
    },
    {
        value: 'expired' as const,
        label: 'Expired',
        count: props.shareLinks.filter((link) => link.is_expired).length,
    },
]);

const visibleLinks = computed(() =>
    props.shareLinks.filter((link) => {
        if (statusFilter.value === 'active') {
            return !link.is_expired;
        }

        if (statusFilter.value === 'expired') {
            return link.is_expired;
        }

        return true;
    }),
);

function durationFor(linkId: number): string {
    return extendDurations[linkId] ?? props.durations[1]?.value ?? '1d';
}

/** A link ran out while the page was open: fetch fresh rows so it moves to Expired. */
function refreshLinks(): void {
    router.reload({ only: ['shareLinks'] });
}

async function copy(url: string): Promise<void> {
    await navigator.clipboard.writeText(url);
    toast.success('Link copied');
}
</script>

<template>
    <Head title="Share links" />

    <div class="page stagger">
        <div class="page-head">
            <Heading
                title="Share links"
                description="Public download links · extend or delete them at any time"
            />
        </div>

        <div class="flex flex-col gap-3">
            <div class="toolbar">
                <div class="seg" role="radiogroup" aria-label="Status">
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        role="radio"
                        class="seg-item press"
                        :aria-checked="statusFilter === tab.value"
                        @click="statusFilter = tab.value"
                    >
                        {{ tab.label }}
                        <span class="count">{{ tab.count }}</span>
                    </button>
                </div>
            </div>

            <div class="raised">
                <div class="card-head">
                    <div class="flex items-center gap-2.5">
                        <span class="tile tile-24"><Link2 /></span>
                        <span class="card-title">Links</span>
                    </div>
                </div>
                <div class="well table-scroll">
                    <div v-if="shareLinks.length === 0" class="empty">
                        <b>No share links yet</b>
                        Create one from the Files page.
                    </div>
                    <div v-else-if="visibleLinks.length === 0" class="empty">
                        <b>No {{ statusFilter }} links</b>
                        Pick another status to see the rest.
                    </div>
                    <table v-else class="data-table">
                        <thead>
                            <tr>
                                <th>File</th>
                                <th>Link</th>
                                <th>Status</th>
                                <th class="r">Downloads</th>
                                <th>Extend</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="link in visibleLinks" :key="link.id">
                                <td data-label="File">
                                    <div
                                        class="row-title max-w-[14rem] truncate"
                                        :title="link.file_name"
                                    >
                                        {{ link.file_name }}
                                    </div>
                                    <div class="text-xs text-ink-2">
                                        {{ formatBytes(link.file_size) }}
                                    </div>
                                </td>
                                <td data-label="Link">
                                    <div class="flex items-center gap-1">
                                        <span
                                            class="row-sub mt-0 max-w-[15rem] truncate"
                                            :title="link.url"
                                            >{{ link.url }}</span
                                        >
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    aria-label="Copy link"
                                                    @click="copy(link.url)"
                                                >
                                                    <Copy />
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent
                                                >Copy link</TooltipContent
                                            >
                                        </Tooltip>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <div
                                        class="flex flex-col items-end gap-1 md:items-start"
                                    >
                                        <Badge
                                            v-if="link.is_expired"
                                            variant="secondary"
                                            >Expired</Badge
                                        >
                                        <CountdownRing
                                            v-else
                                            :starts-at="link.created_at"
                                            :ends-at="link.expires_at"
                                            :size="22"
                                            :stroke="3"
                                            :title="`Ends ${formatDateTime(link.expires_at)}`"
                                            @expired="refreshLinks"
                                        />
                                        <span
                                            v-if="link.is_expired"
                                            class="text-xs text-ink-2"
                                            :title="
                                                formatDateTime(link.expires_at)
                                            "
                                        >
                                            Ended
                                            {{
                                                formatRelative(link.expires_at)
                                            }}
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Downloads" class="r">
                                    <div
                                        class="inline-flex items-center gap-2.5"
                                    >
                                        <Sparkline
                                            v-if="link.activity.length"
                                            :values="link.activity"
                                        />
                                        <span class="num min-w-6">{{
                                            link.download_count.toLocaleString()
                                        }}</span>
                                    </div>
                                </td>
                                <td data-label="Extend">
                                    <Form
                                        v-bind="
                                            ShareLinkController.update.form(
                                                link.id,
                                            )
                                        "
                                        :options="{ preserveScroll: true }"
                                        class="flex items-center gap-2"
                                        v-slot="{ processing }"
                                    >
                                        <DurationSelect
                                            :model-value="durationFor(link.id)"
                                            :options="durations"
                                            class="h-8"
                                            @update:model-value="
                                                (value) =>
                                                    (extendDurations[link.id] =
                                                        value ?? '1d')
                                            "
                                        />
                                        <Button
                                            type="submit"
                                            size="sm"
                                            variant="outline"
                                            :disabled="processing"
                                        >
                                            Extend
                                        </Button>
                                    </Form>
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <Dialog>
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <DialogTrigger as-child>
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            aria-label="Delete link"
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    </DialogTrigger>
                                                </TooltipTrigger>
                                                <TooltipContent
                                                    >Delete link</TooltipContent
                                                >
                                            </Tooltip>
                                            <DialogContent>
                                                <Form
                                                    v-bind="
                                                        ShareLinkController.destroy.form(
                                                            link.id,
                                                        )
                                                    "
                                                    :options="{
                                                        preserveScroll: true,
                                                    }"
                                                    class="grid gap-4"
                                                    v-slot="{ processing }"
                                                >
                                                    <DialogHeader>
                                                        <DialogTitle
                                                            >Delete this
                                                            link?</DialogTitle
                                                        >
                                                        <DialogDescription>
                                                            The link stops
                                                            working right away.
                                                            {{ link.file_name }}
                                                            is kept.
                                                        </DialogDescription>
                                                    </DialogHeader>
                                                    <DialogFooter class="gap-2">
                                                        <DialogClose as-child>
                                                            <Button
                                                                variant="outline"
                                                                >Cancel</Button
                                                            >
                                                        </DialogClose>
                                                        <Button
                                                            type="submit"
                                                            variant="destructive"
                                                            :disabled="
                                                                processing
                                                            "
                                                        >
                                                            <Trash2 /> Delete
                                                            link
                                                        </Button>
                                                    </DialogFooter>
                                                </Form>
                                            </DialogContent>
                                        </Dialog>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
