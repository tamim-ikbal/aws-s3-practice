<?php

namespace App\Http\Controllers\ShareLinks;

use App\Actions\ShareLinks\CreateSharedDownloadUrl;
use App\Actions\ShareLinks\CreateSharedPreviewUrl;
use App\Enums\PreviewKind;
use App\Http\Controllers\Controller;
use App\Models\ShareLink;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SharedFileController extends Controller
{
    /**
     * Public landing page for a share link.
     */
    public function show(string $token): Response
    {
        $shareLink = ShareLink::with('file:id,name,size,mime_type')->where('token', $token)->firstOrFail();
        $isExpired = $shareLink->isExpired();
        $previewKind = PreviewKind::fromMimeType($shareLink->file->mime_type);

        return Inertia::render('shared/Show', [
            'token' => $shareLink->token,
            'isExpired' => $isExpired,
            'sharedAt' => $shareLink->created_at?->toIso8601String(),
            'expiresAt' => $shareLink->expires_at->toIso8601String(),
            'file' => $isExpired ? null : [
                'name' => $shareLink->file->name,
                'size' => $shareLink->file->size,
                'mime_type' => $shareLink->file->mime_type,
                'preview_kind' => $previewKind?->value,
                'download_count' => $shareLink->download_count,
            ],
        ]);
    }

    /**
     * Redirect to a short-lived signed URL that shows the file inline.
     */
    public function preview(string $token, CreateSharedPreviewUrl $createSharedPreviewUrl): RedirectResponse
    {
        $shareLink = ShareLink::with('file')->where('token', $token)->firstOrFail();

        abort_if($shareLink->isExpired(), 410, __('This share link has expired.'));

        $url = $createSharedPreviewUrl->handle($shareLink);

        abort_if($url === null, 404);

        return redirect()->away($url);
    }

    /**
     * Redirect to a short-lived signed URL for the stored object.
     */
    public function download(string $token, CreateSharedDownloadUrl $createSharedDownloadUrl): RedirectResponse
    {
        $shareLink = ShareLink::with('file')->where('token', $token)->firstOrFail();

        abort_if($shareLink->isExpired(), 410, __('This share link has expired.'));

        return redirect()->away($createSharedDownloadUrl->handle($shareLink));
    }
}
