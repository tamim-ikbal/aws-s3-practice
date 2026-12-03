<?php

namespace App\Policies;

use App\Models\ShareLink;
use App\Models\User;

class ShareLinkPolicy
{
    /**
     * Determine whether the user can extend the share link.
     */
    public function update(User $user, ShareLink $shareLink): bool
    {
        return $shareLink->file->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the share link.
     */
    public function delete(User $user, ShareLink $shareLink): bool
    {
        return $shareLink->file->user_id === $user->id;
    }
}
