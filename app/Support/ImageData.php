<?php

namespace App\Support;

class ImageData
{
    public static function dataUri(mixed $image): ?string
    {
        if ($image === null || $image === '') {
            return null;
        }

        if (is_resource($image)) {
            $image = stream_get_contents($image);
        }

        if (! is_string($image)) {
            return null;
        }

        if (! str_starts_with($image, "\x89PNG\r\n\x1a\n")
            && ! str_starts_with($image, "\xff\xd8")
            && ! str_starts_with($image, 'RIFF')
            && ! str_starts_with($image, 'GIF87a')
            && ! str_starts_with($image, 'GIF89a')) {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($image) ?: 'application/octet-stream';

        return 'data:'.$mime.';base64,'.base64_encode($image);
    }
}
