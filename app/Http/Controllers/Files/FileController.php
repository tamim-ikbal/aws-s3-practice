<?php

namespace App\Http\Controllers\Files;

use App\Actions\Files\DeleteFile;
use App\Enums\FileStatus;
use App\Enums\ShareLinkDuration;
use App\Http\Controllers\Controller;
use App\Http\Requests\Files\DeleteFileRequest;
use App\Models\File;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FileController extends Controller
{
    /**
     * List the user's uploaded files.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('files/Index', [
            'files' => $request->user()->files()
                ->where('status', FileStatus::Uploaded)
                ->withCount(['shareLinks as active_links_count' => fn ($query) => $query->where('expires_at', '>', now())])
                ->latest('uploaded_at')
                ->get()
                ->map(fn (File $file) => [
                    'id' => $file->id,
                    'name' => $file->name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'uploaded_at' => $file->uploaded_at?->toIso8601String(),
                    'active_links_count' => $file->active_links_count,
                ]),
            'durations' => ShareLinkDuration::options(),
            'maxUploadMb' => config('filesystems.uploads.max_size_mb'),
        ]);
    }

    /**
     * Delete the file, its share links and the stored object.
     */
    public function destroy(DeleteFileRequest $request, File $file, DeleteFile $deleteFile): RedirectResponse
    {
        $deleteFile->handle($file);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File deleted.')]);

        return back();
    }
}
