<?php

namespace App\Http\Controllers;

use App\Enums\FileStatus;
use App\Models\ShareLinkDownload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show a quick summary of the user's files and links.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $uploadedFiles = $user->files()->where('status', FileStatus::Uploaded);

        return Inertia::render('Dashboard', [
            'stats' => [
                'files' => (clone $uploadedFiles)->count(),
                'storageBytes' => (int) (clone $uploadedFiles)->sum('size'),
                'activeLinks' => $user->shareLinks()->where('expires_at', '>', now())->count(),
                'downloads' => (int) $user->shareLinks()->sum('download_count'),
            ],
            'activity' => ShareLinkDownload::dailyCountsForUser($user, 14),
        ]);
    }
}
