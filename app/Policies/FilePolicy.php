<?php

namespace App\Policies;

use App\Models\File;
use App\Models\User;

class FilePolicy
{
    /**
     * Determine whether the user can change the file or share it.
     */
    public function update(User $user, File $file): bool
    {
        return $file->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the file.
     */
    public function delete(User $user, File $file): bool
    {
        return $file->user_id === $user->id;
    }
}
