<?php

namespace App\Enums;

enum FileStatus: string
{
    /** A row exists and an upload URL was issued, but the bytes have not been confirmed yet. */
    case Pending = 'pending';

    /** The object exists in storage and the file can be shared. */
    case Uploaded = 'uploaded';
}
