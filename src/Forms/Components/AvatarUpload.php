<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Support\Media\AllowedMimeTypes;

class AvatarUpload extends ImageUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        // Filament's avatar() replaces the image allowlist with image/*.
        $this->avatar()
            ->acceptedFileTypes(AllowedMimeTypes::images())
            ->visibility('private')
            ->columnSpanFull();
    }
}
