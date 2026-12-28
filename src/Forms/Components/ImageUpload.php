<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Support\Media\AllowedMimeTypes;

class ImageUpload extends MediaUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->acceptedFileTypes(AllowedMimeTypes::images())
            ->maxSize(config('filament-support.uploads.images.max_size', 5120));
    }
}
