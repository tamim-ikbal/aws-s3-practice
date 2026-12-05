<?php

namespace App\Actions\ShareLinks;

use App\Models\ShareLink;
use Illuminate\Support\Facades\Storage;

class CreateSharedDownloadUrl
{
    /**
     * Count the download and return a short-lived signed URL for the object.
     */
    public function handle(ShareLink $shareLink): string
    {
        $file = $shareLink->file;

        $shareLink->increment('download_count', 1, ['last_downloaded_at' => now()]);
        $shareLink->downloads()->create();

        $options = [
            'ResponseContentDisposition' => 'attachment; filename="'.addcslashes($file->name, '"\\').'"',
        ];

        if ($file->mime_type !== null) {
            $options['ResponseContentType'] = $file->mime_type;
        }

        return Storage::disk($file->disk)->temporaryUrl(
            $file->path,
            now()->addMinutes(config('filesystems.uploads.download_url_ttl_minutes')),
            $options,
        );
    }
}
