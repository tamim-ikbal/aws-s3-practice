<?php

namespace App\Http\Controllers\ShareLinks;

use App\Actions\ShareLinks\CreateSharedDownloadUrl;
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

        return Inertia::render('shared/Show', [
            'token' => $shareLink->token,
            'isExpired' => $shareLink->isExpired(),
            'expiresAt' => $shareLink->expires_at->toIso8601String(),
            'file' => $shareLink->isExpired() ? null : [
                'name' => $shareLink->file->name,
                'size' => $shareLink->file->size,
                'mime_type' => $shareLink->file->mime_type,
            ],
        ]);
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
