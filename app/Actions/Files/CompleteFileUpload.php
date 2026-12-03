<?php

namespace App\Actions\Files;

use App\Enums\FileStatus;
use App\Jobs\DeleteStoredObject;
use App\Models\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CompleteFileUpload
{
    /**
     * Confirm the browser finished uploading and record the real size.
     *
     * @throws ValidationException
     */
    public function handle(File $file): File
    {
        if ($file->status === FileStatus::Uploaded) {
            return $file;
        }

        $storage = Storage::disk($file->disk);

        if (! $storage->exists($file->path)) {
            throw ValidationException::withMessages([
                'file' => __('The upload did not reach storage. Please try again.'),
            ]);
        }

        $size = $storage->size($file->path);

        if ($size > config('filesystems.uploads.max_size_mb') * 1024 * 1024) {
            $file->delete();
            DeleteStoredObject::dispatch($file->disk, $file->path);

            throw ValidationException::withMessages([
                'file' => __('The file is larger than :max MB.', ['max' => config('filesystems.uploads.max_size_mb')]),
            ]);
        }

        $file->update([
            'size' => $size,
            'status' => FileStatus::Uploaded,
            'uploaded_at' => now(),
        ]);

        return $file;
    }
}
