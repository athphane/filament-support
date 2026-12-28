<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Forms\Components\Concerns\HasPdfPreview;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload as BaseSpatieFileUpload;

class MediaUpload extends BaseSpatieFileUpload
{
    use HasPdfPreview;

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->disk(fn (): string => config('filament-support.uploads.disk') ?? config('media-library.disk_name'))
            ->maxSize(config('filament-support.uploads.max_size', 10240))
            ->preserveFilenames(config('filament-support.uploads.preserve_filenames', false))
            ->downloadable(config('filament-support.uploads.downloadable', true))
            ->openable(config('filament-support.uploads.openable', true))
            ->previewable(config('filament-support.uploads.previewable', true));
    }

    public function getVisibility(): string
    {
        return $this->getCustomVisibility() ?? config("filesystems.disks.{$this->getDiskName()}.visibility", 'private');
    }

    public function getCollection(): ?string
    {
        return parent::getCollection() ?? $this->getName();
    }
}
