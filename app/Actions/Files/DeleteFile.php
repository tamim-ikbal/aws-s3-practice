<?php

namespace App\Actions\Files;

use App\Jobs\DeleteStoredObject;
use App\Models\File;

class DeleteFile
{
    /**
     * Delete the file and its share links, then remove the object in the background.
     */
    public function handle(File $file): void
    {
        $file->delete();

        DeleteStoredObject::dispatch($file->disk, $file->path);
    }
}
