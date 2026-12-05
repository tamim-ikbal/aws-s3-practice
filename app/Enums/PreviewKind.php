<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum PreviewKind: string
{
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Pdf = 'pdf';

    /**
     * Pick how a file can be shown in the browser, or null when it can only be downloaded.
     *
     * SVG is left out on purpose: it can carry scripts.
     */
    public static function fromMimeType(?string $mimeType): ?self
    {
        $mimeType = Str::lower((string) $mimeType);

        return match (true) {
            $mimeType === 'application/pdf' => self::Pdf,
            in_array($mimeType, ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif'], true) => self::Image,
            Str::startsWith($mimeType, 'video/') => self::Video,
            Str::startsWith($mimeType, 'audio/') => self::Audio,
            default => null,
        };
    }
}
