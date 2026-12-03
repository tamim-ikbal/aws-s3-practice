<script setup lang="ts">
import { Form, Head, router, useHttp } from '@inertiajs/vue3';
import { FileUp, Files, Link2, Trash2 } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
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
const uploadProgress = ref<number | null>(null);
const uploadingName = ref('');
const uploadError = ref<string | null>(null);
const shareDuration = ref(props.durations[1]?.value ?? '1d');

const uploadRequest = useHttp<
    { name: string; size: number; mime_type: string | null },
    UploadTicket
>({ name: '', size: 0, mime_type: null });

/**
 * Upload the bytes straight to storage (S3) using the signed URL,
 * so the app server never receives the file body.
 */
function putToStorage(file: File, ticket: UploadTicket): Promise<void> {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('PUT', ticket.upload_url);

        Object.entries(ticket.upload_headers).forEach(([header, value]) =>
            request.setRequestHeader(header, value),
        );

        request.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                uploadProgress.value = Math.round(
                    (event.loaded / event.total) * 100,
                );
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
        request.send(file);
    });
}

async function upload(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    uploadError.value = null;

    if (file.size > props.maxUploadMb * 1024 * 1024) {
        uploadError.value = `The file may not be larger than ${props.maxUploadMb} MB.`;
        resetInput();

        return;
    }

    uploadRequest.name = file.name;
    uploadRequest.size = file.size;
    uploadRequest.mime_type = file.type || null;
    uploadingName.value = file.name;

    try {
        uploadProgress.value = 0;

        const ticket = await uploadRequest.post(
            FileUploadController.store.url(),
        );

        await putToStorage(file, ticket);

        router.post(
            FileUploadController.complete.url(ticket.file_id),
            {},
            { preserveScroll: true },
        );
    } catch (error) {
        const errors = uploadRequest.errors as Record<string, string>;
        uploadError.value =
            Object.values(errors)[0] ??
            (error instanceof Error ? error.message : 'Upload failed.');
    } finally {
        uploadProgress.value = null;
        resetInput();
    }
}

function resetInput(): void {
    if (fileInput.value) {
        fileInput.value.value = '';
    }
}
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
                    class="hidden"
                    @change="upload"
                />
                <Button
                    :disabled="uploadProgress !== null"
                    @click="fileInput?.click()"
                >
                    <Spinner v-if="uploadProgress !== null" />
                    <FileUp v-else />
                    Upload file
                </Button>
                <InputError
                    :message="uploadError ?? $page.props.errors?.file"
                />
            </div>
        </div>

        <div v-if="uploadProgress !== null" class="raised pop-in">
            <div class="card-head">
                <span class="card-title truncate">{{ uploadingName }}</span>
                <span class="num text-xs text-ink-2"
                    >{{ uploadProgress }}%</span
                >
            </div>
            <div class="well p-4">
                <div class="h-1 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-brand transition-[width] duration-150"
                        :style="{ width: `${uploadProgress}%` }"
                    />
                </div>
            </div>
        </div>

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
                    Upload a file to create a share link for it.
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
