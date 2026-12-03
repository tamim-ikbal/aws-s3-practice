<?php

namespace App\Http\Controllers\Files;

use App\Actions\Files\CompleteFileUpload;
use App\Actions\Files\CreateFileUpload;
use App\Http\Controllers\Controller;
use App\Http\Requests\Files\CompleteFileUploadRequest;
use App\Http\Requests\Files\StoreFileUploadRequest;
use App\Models\File;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class FileUploadController extends Controller
{
    /**
     * Step 1: register the file and hand the browser a signed upload URL.
     */
    public function store(StoreFileUploadRequest $request, CreateFileUpload $createFileUpload): JsonResponse
    {
        ['file' => $file, 'url' => $url, 'headers' => $headers] = $createFileUpload->handle(
            $request->user(),
            $request->fileName(),
            $request->mimeType(),
        );

        return response()->json([
            'file_id' => $file->id,
            'upload_url' => $url,
            'upload_headers' => collect($headers)
                ->except(['host', 'Host'])
                ->map(fn ($value) => is_array($value) ? implode(', ', $value) : $value),
        ], 201);
    }

    /**
     * Step 2: the browser finished uploading; mark the file as ready.
     */
    public function complete(CompleteFileUploadRequest $request, File $file, CompleteFileUpload $completeFileUpload): RedirectResponse
    {
        $completeFileUpload->handle($file);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File uploaded.')]);

        return back();
    }
}
