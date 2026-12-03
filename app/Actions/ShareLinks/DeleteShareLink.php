<?php

namespace App\Actions\ShareLinks;

use App\Models\ShareLink;

class DeleteShareLink
{
    /**
     * Revoke the public link. The file itself is kept.
     */
    public function handle(ShareLink $shareLink): void
    {
        $shareLink->delete();
    }
}
