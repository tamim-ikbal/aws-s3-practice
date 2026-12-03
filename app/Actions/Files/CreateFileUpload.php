<?php

namespace App\Actions\Files;

use App\Enums\FileStatus;
use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CreateFileUpload
{
    /**
     * Create a pending file and a signed URL the browser can upload it to.
     *
     * @return array{file: File, url: string, headers: array<string, mixed>}
     */
    public function handle(User $user, string $name, ?string $mimeType): array
    {
        $disk = config('filesystems.default');
        $extension = Str::lower(pathinfo($name, PATHINFO_EXTENSION));

        $file = $user->files()->create([
            'name' => $name,
            'disk' => $disk,
            'path' => 'uploads/'.$user->id.'/'.Str::uuid().($extension !== '' ? '.'.$extension : ''),
            'mime_type' => $mimeType,
            'size' => 0,
            'status' => FileStatus::Pending,
        ]);

        ['url' => $url, 'headers' => $headers] = Storage::disk($disk)->temporaryUploadUrl(
            $file->path,
            now()->addMinutes(config('filesystems.uploads.upload_url_ttl_minutes')),
        );

        return ['file' => $file, 'url' => $url, 'headers' => $headers];
    }
}
