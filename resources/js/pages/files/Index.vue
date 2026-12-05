<script setup lang="ts">
import { Form, Head, router, useHttp } from '@inertiajs/vue3';
import {
    CircleAlert,
    CircleCheck,
    CloudUpload,
    FileUp,
    Files,
    Link2,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import FileController from '@/actions/App/Http/Controllers/Files/FileController';
import FileUploadController from '@/actions/App/Http/Controllers/Files/FileUploadController';
import ShareLinkController from '@/actions/App/Http/Controllers/ShareLinks/ShareLinkController';
import DurationSelect from '@/components/DurationSelect.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatBytes, formatDateTime } from '@/lib/format';
import { index } from '@/routes/files';
import type { DurationOption, UserFile } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Files', href: index() }],
    },
});

const props = defineProps<{
    files: UserFile[];
    durations: DurationOption[];
    maxUploadMb: number;
}>();

type UploadTicket = {
    file_id: number;
    upload_url: string;
    upload_headers: Record<string, string>;
};

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');
const shareDuration = ref(props.durations[1]?.value ?? '1d');

type UploadStatus = 'queued' | 'uploading' | 'done' | 'failed';

type QueuedUpload = {
    id: number;
    file: File;
    progress: number;
    status: UploadStatus;
    error: string | null;
};

const queue = ref<QueuedUpload[]>([]);
const isProcessing = ref(false);
const isDragging = ref(false);
let nextUploadId = 1;
let dragDepth = 0;
let clearTimer: ReturnType<typeof setTimeout> | undefined;

const uploadRequest = useHttp<
    { name: string; size: number; mime_type: string | null },
    UploadTicket
>({ name: '', size: 0, mime_type: null });

const finishedCount = computed(
    () => queue.value.filter((item) => item.status === 'done').length,
);

const overallProgress = computed(() => {
    if (queue.value.length === 0) {
        return 0;
    }

    const totalBytes =
        queue.value.reduce((sum, item) => sum + item.file.size, 0) || 1;
    const sentBytes = queue.value.reduce(
        (sum, item) =>
            sum +
            item.file.size *
                (item.status === 'done' || item.status === 'failed'
                    ? 1
                    : item.progress / 100),
        0,
    );

    return Math.round((sentBytes / totalBytes) * 100);
});

/**
 * Upload the bytes straight to storage (S3) using the signed URL,
 * so the app server never receives the file body.
 */
function putToStorage(item: QueuedUpload, ticket: UploadTicket): Promise<void> {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('PUT', ticket.upload_url);

        Object.entries(ticket.upload_headers).forEach(([header, value]) =>
            request.setRequestHeader(header, value),
        );

        request.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                item.progress = Math.round((event.loaded / event.total) * 100);
            }
        };
        request.onload = () =>
            request.status >= 200 && request.status < 300
                ? resolve()
                : reject(new Error(`Storage responded with ${request.status}`));
        request.onerror = () =>
            reject(
                new Error(
                    'Could not reach storage. Check the bucket CORS settings.',
                ),
            );
        request.send(item.file);
    });
}

function completeUpload(fileId: number): Promise<void> {
    return new Promise((resolve) =>
        router.post(
            FileUploadController.complete.url(fileId),
            {},
            { preserveScroll: true, onFinish: () => resolve() },
        ),
    );
}

async function uploadOne(item: QueuedUpload): Promise<void> {
    item.status = 'uploading';
    uploadRequest.name = item.file.name;
    uploadRequest.size = item.file.size;
    uploadRequest.mime_type = item.file.type || null;

    try {
        const ticket = await uploadRequest.post(
            FileUploadController.store.url(),
        );

        await putToStorage(item, ticket);
        await completeUpload(ticket.file_id);

        item.progress = 100;
        item.status = 'done';
    } catch (error) {
        const errors = uploadRequest.errors as Record<string, string>;
        item.status = 'failed';
        item.error =
            Object.values(errors)[0] ??
            (error instanceof Error ? error.message : 'Upload failed.');
    }
}

/** Upload queued files one after another, then tidy the list away. */
async function processQueue(): Promise<void> {
    if (isProcessing.value) {
        return;
    }

    isProcessing.value = true;
    clearTimeout(clearTimer);

    let item = queue.value.find((entry) => entry.status === 'queued');

    while (item) {
        await uploadOne(item);
        item = queue.value.find((entry) => entry.status === 'queued');
    }

    isProcessing.value = false;

    if (queue.value.every((entry) => entry.status === 'done')) {
        clearTimer = setTimeout(() => (queue.value = []), 2500);
    }
}

function enqueue(files: FileList | File[]): void {
    const maxBytes = props.maxUploadMb * 1024 * 1024;

    for (const file of Array.from(files)) {
        const isTooLarge = file.size > maxBytes;

        queue.value.push({
            id: nextUploadId++,
            file,
            progress: 0,
            status: isTooLarge ? 'failed' : 'queued',
            error: isTooLarge ? `Larger than ${props.maxUploadMb} MB.` : null,
        });
    }

    processQueue();
}

function onFilesPicked(event: Event): void {
    const files = (event.target as HTMLInputElement).files;

    if (files?.length) {
        enqueue(files);
    }

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function dismiss(id: number): void {
    queue.value = queue.value.filter((item) => item.id !== id);
}

function carriesFiles(event: DragEvent): boolean {
    return Array.from(event.dataTransfer?.types ?? []).includes('Files');
}

function onDragEnter(event: DragEvent): void {
    if (!carriesFiles(event)) {
        return;
    }

    event.preventDefault();
    dragDepth++;
    isDragging.value = true;
}

function onDragOver(event: DragEvent): void {
    if (carriesFiles(event)) {
        event.preventDefault();
    }
}

function onDragLeave(event: DragEvent): void {
    if (!carriesFiles(event)) {
        return;
    }

    dragDepth = Math.max(0, dragDepth - 1);

    if (dragDepth === 0) {
        isDragging.value = false;
    }
}

function onDrop(event: DragEvent): void {
    if (!carriesFiles(event)) {
        return;
    }

    event.preventDefault();
    dragDepth = 0;
    isDragging.value = false;

    if (event.dataTransfer?.files.length) {
        enqueue(event.dataTransfer.files);
    }
}

function onEscape(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        dragDepth = 0;
        isDragging.value = false;
    }
}

onMounted(() => {
    window.addEventListener('dragenter', onDragEnter);
    window.addEventListener('dragover', onDragOver);
    window.addEventListener('dragleave', onDragLeave);
    window.addEventListener('drop', onDrop);
    window.addEventListener('keydown', onEscape);
});

onBeforeUnmount(() => {
    window.removeEventListener('dragenter', onDragEnter);
    window.removeEventListener('dragover', onDragOver);
    window.removeEventListener('dragleave', onDragLeave);
    window.removeEventListener('drop', onDrop);
    window.removeEventListener('keydown', onEscape);
    clearTimeout(clearTimer);
});
</script>

<template>
    <Head title="Files" />

    <div class="page stagger">
        <div class="page-head">
            <Heading
                title="Files"
                :description="`Up to ${maxUploadMb} MB per file · uploaded straight to storage`"
            />
            <div class="flex flex-col items-end gap-2">
                <input
                    ref="fileInput"
                    type="file"
                    multiple
                    class="hidden"
                    @change="onFilesPicked"
                />
                <Button @click="fileInput?.click()">
                    <Spinner v-if="isProcessing" />
                    <FileUp v-else />
                    Upload files
                </Button>
                <span class="hidden text-xs text-ink-3 md:block"
                    >or drop them anywhere on this page</span
                >
                <InputError :message="$page.props.errors?.file" />
            </div>
        </div>

        <div v-if="queue.length" class="raised pop-in">
            <div class="card-head">
                <div class="flex items-center gap-2.5">
                    <span class="tile tile-24"><CloudUpload /></span>
                    <span class="card-title">Uploads</span>
                    <span class="count"
                        >{{ finishedCount }}/{{ queue.length }}</span
                    >
                </div>
                <span class="num text-xs text-ink-2"
                    >{{ overallProgress }}%</span
                >
            </div>
            <div class="well">
                <div v-for="item in queue" :key="item.id" class="upload-row">
                    <span
                        class="grid size-6 place-items-center"
                        :class="{
                            'text-ok': item.status === 'done',
                            'text-bad': item.status === 'failed',
                            'text-brand': item.status === 'uploading',
                            'text-ink-3': item.status === 'queued',
                        }"
                    >
                        <CircleCheck
                            v-if="item.status === 'done'"
                            class="pop-in size-4"
                        />
                        <CircleAlert
                            v-else-if="item.status === 'failed'"
                            class="pop-in size-4"
                        />
                        <Spinner
                            v-else-if="item.status === 'uploading'"
                            class="size-4"
                        />
                        <FileUp v-else class="size-4" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-baseline justify-between gap-3">
                            <span
                                class="truncate text-[13px] font-medium text-ink"
                                :title="item.file.name"
                                >{{ item.file.name }}</span
                            >
                            <span
                                class="num shrink-0 text-xs"
                                :class="
                                    item.status === 'failed'
                                        ? 'text-bad'
                                        : 'text-ink-2'
                                "
                            >
                                <template v-if="item.status === 'failed'">{{
                                    item.error
                                }}</template>
                                <template v-else-if="item.status === 'queued'"
                                    >Waiting ·
                                    {{ formatBytes(item.file.size) }}</template
                                >
                                <template v-else-if="item.status === 'done'"
                                    >Uploaded</template
                                >
                                <template v-else
                                    >{{ item.progress }}% of
                                    {{ formatBytes(item.file.size) }}</template
                                >
                            </span>
                        </div>
                        <div class="upload-bar">
                            <div
                                :class="{
                                    'is-done': item.status === 'done',
                                    'is-failed': item.status === 'failed',
                                }"
                                :style="{
                                    width: `${item.status === 'failed' ? 100 : item.progress}%`,
                                }"
                            />
                        </div>
                    </div>
                    <Button
                        v-if="
                            item.status === 'failed' || item.status === 'done'
                        "
                        size="icon"
                        variant="ghost"
                        aria-label="Remove from list"
                        @click="dismiss(item.id)"
                    >
                        <X />
                    </Button>
                    <span v-else class="size-8" />
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="isDragging" class="dropzone">
                <div class="dropzone-target">
                    <span class="dropzone-icon"><CloudUpload /></span>
                    <p class="text-base font-medium text-ink">Drop to upload</p>
                    <p class="text-[13px] text-ink-2">
                        Files go straight to storage · up to
                        {{ maxUploadMb }} MB each
                    </p>
                </div>
            </div>
        </Teleport>

        <div class="raised">
            <div class="card-head">
                <div class="flex items-center gap-2.5">
                    <span class="tile tile-24"><Files /></span>
                    <span class="card-title">All files</span>
                    <span class="count">{{ files.length }}</span>
                </div>
            </div>
            <div class="well table-scroll">
                <div v-if="files.length === 0" class="empty">
                    <b>No files yet</b>
                    Upload a file, or drop one anywhere on this page, to create
                    a share link for it.
                </div>
                <table v-else class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th class="r">Size</th>
                            <th>Uploaded</th>
                            <th class="r">Active links</th>
                            <th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="file in files" :key="file.id">
                            <td data-label="Name">
                                <div
                                    class="row-title max-w-[22rem] truncate"
                                    :title="file.name"
                                >
                                    {{ file.name }}
                                </div>
                                <div v-if="file.mime_type" class="row-sub">
                                    {{ file.mime_type }}
                                </div>
                            </td>
                            <td data-label="Size" class="r">
                                {{ formatBytes(file.size) }}
                            </td>
                            <td data-label="Uploaded" class="muted">
                                {{ formatDateTime(file.uploaded_at) }}
                            </td>
                            <td data-label="Active links" class="r">
                                <span
                                    v-if="file.active_links_count > 0"
                                    class="text-brand"
                                    >{{ file.active_links_count }}</span
                                >
                                <span v-else class="text-ink-3">–</span>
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
                                                        aria-label="Create share link"
                                                    >
                                                        <Link2 />
                                                    </Button>
                                                </DialogTrigger>
                                            </TooltipTrigger>
                                            <TooltipContent
                                                >Create share
                                                link</TooltipContent
                                            >
                                        </Tooltip>
                                        <DialogContent>
                                            <Form
                                                v-bind="
                                                    ShareLinkController.store.form(
                                                        file.id,
                                                    )
                                                "
                                                class="grid gap-4"
                                                v-slot="{ errors, processing }"
                                            >
                                                <DialogHeader>
                                                    <DialogTitle
                                                        >Create share
                                                        link</DialogTitle
                                                    >
                                                    <DialogDescription>
                                                        Anyone with the link can
                                                        download
                                                        {{ file.name }} until it
                                                        expires.
                                                    </DialogDescription>
                                                </DialogHeader>

                                                <div
                                                    class="well grid gap-1.5 p-4"
                                                >
                                                    <Label
                                                        :for="`duration-${file.id}`"
                                                        >Expires after</Label
                                                    >
                                                    <DurationSelect
                                                        :id="`duration-${file.id}`"
                                                        v-model="shareDuration"
                                                        :options="durations"
                                                        class="w-full"
                                                    />
                                                    <InputError
                                                        :message="
                                                            errors.duration
                                                        "
                                                    />
                                                </div>

                                                <DialogFooter class="gap-2">
                                                    <DialogClose as-child>
                                                        <Button
                                                            variant="outline"
                                                            >Cancel</Button
                                                        >
                                                    </DialogClose>
                                                    <Button
                                                        type="submit"
                                                        :disabled="processing"
                                                    >
                                                        <Spinner
                                                            v-if="processing"
                                                        />
                                                        Create link
                                                    </Button>
                                                </DialogFooter>
                                            </Form>
                                        </DialogContent>
                                    </Dialog>

                                    <Dialog>
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <DialogTrigger as-child>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        aria-label="Delete file"
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                </DialogTrigger>
                                            </TooltipTrigger>
                                            <TooltipContent
                                                >Delete file</TooltipContent
                                            >
                                        </Tooltip>
                                        <DialogContent>
                                            <Form
                                                v-bind="
                                                    FileController.destroy.form(
                                                        file.id,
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
                                                        file?</DialogTitle
                                                    >
                                                    <DialogDescription>
                                                        {{ file.name }} and its
                                                        share links are deleted.
                                                        Shared links stop
                                                        working.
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
                                                        :disabled="processing"
                                                    >
                                                        <Trash2 /> Delete file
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
</template>
