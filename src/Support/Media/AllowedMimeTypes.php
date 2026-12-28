<?php

namespace Athphane\FilamentSupport\Support\Media;

final class AllowedMimeTypes
{
    /** @return list<string> */
    public static function images(): array
    {
        return config('filament-support.uploads.images.mime_types', ['image/jpeg', 'image/png', 'image/webp']);
    }

    /** @return list<string> */
    public static function documents(): array
    {
        return config('filament-support.uploads.documents.mime_types', ['application/pdf', 'image/jpeg', 'image/png']);
    }
}
