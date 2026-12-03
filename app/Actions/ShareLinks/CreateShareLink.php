<?php

namespace App\Actions\ShareLinks;

use App\Enums\ShareLinkDuration;
use App\Models\File;
use App\Models\ShareLink;
use Illuminate\Support\Str;

class CreateShareLink
{
    /**
     * Create a public link for the file that expires after the given duration.
     */
    public function handle(File $file, ShareLinkDuration $duration): ShareLink
    {
        return $file->shareLinks()->create([
            'token' => Str::random(40),
            'expires_at' => $duration->addTo(now()),
        ]);
    }
}
