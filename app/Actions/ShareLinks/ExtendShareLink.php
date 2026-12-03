<?php

namespace App\Actions\ShareLinks;

use App\Enums\ShareLinkDuration;
use App\Models\ShareLink;

class ExtendShareLink
{
    /**
     * Push the expiry forward, counting from now if the link already expired.
     */
    public function handle(ShareLink $shareLink, ShareLinkDuration $duration): ShareLink
    {
        $startsFrom = $shareLink->isExpired() ? now() : $shareLink->expires_at;

        $shareLink->update([
            'expires_at' => $duration->addTo($startsFrom),
        ]);

        return $shareLink;
    }
}
