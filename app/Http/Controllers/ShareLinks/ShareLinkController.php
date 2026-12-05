<?php

namespace App\Http\Controllers\ShareLinks;

use App\Actions\ShareLinks\CreateShareLink;
use App\Actions\ShareLinks\DeleteShareLink;
use App\Actions\ShareLinks\ExtendShareLink;
use App\Enums\ShareLinkDuration;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShareLinks\DeleteShareLinkRequest;
use App\Http\Requests\ShareLinks\StoreShareLinkRequest;
use App\Http\Requests\ShareLinks\UpdateShareLinkRequest;
use App\Models\File;
use App\Models\ShareLink;
use App\Models\ShareLinkDownload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShareLinkController extends Controller
{
    /**
     * List every share link the user has created.
     */
    public function index(Request $request): Response
    {
        $shareLinks = $request->user()->shareLinks()
            ->with('file:id,name,size')
            ->latest('share_links.created_at')
            ->get();

        $activity = ShareLinkDownload::dailyCountsByLink(
            $shareLinks->map(fn (ShareLink $shareLink) => $shareLink->id)->all(),
            7,
        );

        return Inertia::render('share-links/Index', [
            'shareLinks' => $shareLinks->map(fn (ShareLink $shareLink) => [
                'id' => $shareLink->id,
                'url' => $shareLink->publicUrl(),
                'file_name' => $shareLink->file->name,
                'file_size' => $shareLink->file->size,
                'expires_at' => $shareLink->expires_at->toIso8601String(),
                'is_expired' => $shareLink->isExpired(),
                'download_count' => $shareLink->download_count,
                'activity' => $activity[$shareLink->id] ?? [],
                'created_at' => $shareLink->created_at?->toIso8601String(),
            ]),
            'durations' => ShareLinkDuration::options(),
        ]);
    }

    /**
     * Create a public share link for a file.
     */
    public function store(StoreShareLinkRequest $request, File $file, CreateShareLink $createShareLink): RedirectResponse
    {
        $createShareLink->handle($file, $request->duration());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Share link created.')]);

        return to_route('share-links.index');
    }

    /**
     * Extend when the share link expires.
     */
    public function update(UpdateShareLinkRequest $request, ShareLink $shareLink, ExtendShareLink $extendShareLink): RedirectResponse
    {
        $extendShareLink->handle($shareLink, $request->duration());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Share link extended.')]);

        return back();
    }

    /**
     * Delete the share link so it stops working.
     */
    public function destroy(DeleteShareLinkRequest $request, ShareLink $shareLink, DeleteShareLink $deleteShareLink): RedirectResponse
    {
        $deleteShareLink->handle($shareLink);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Share link deleted.')]);

        return back();
    }
}
