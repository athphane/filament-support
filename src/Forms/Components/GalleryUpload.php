<?php

namespace Athphane\FilamentSupport\Forms\Components;

class GalleryUpload extends ImageUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->multiple()
            ->reorderable(config('filament-support.uploads.gallery.reorderable', true))
            ->panelLayout('grid')
            ->maxFiles(config('filament-support.uploads.gallery.max_files', 10));
    }
}
