<?php

namespace App\Actions\ShareLinks;

use App\Enums\PreviewKind;
use App\Models\ShareLink;
use Illuminate\Support\Facades\Storage;

class CreateSharedPreviewUrl
{
    /**
     * Return a short-lived signed URL that shows the object inline, or null when it cannot be previewed.
     *
     * Previews are not counted as downloads.
     */
    public function handle(ShareLink $shareLink): ?string
    {
        $file = $shareLink->file;

        if (PreviewKind::fromMimeType($file->mime_type) === null) {
            return null;
        }

        return Storage::disk($file->disk)->temporaryUrl(
            $file->path,
            now()->addMinutes(config('filesystems.uploads.download_url_ttl_minutes')),
            [
                'ResponseContentDisposition' => 'inline; filename="'.addcslashes($file->name, '"\\').'"',
                'ResponseContentType' => $file->mime_type,
            ],
        );
    }
}
