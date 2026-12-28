<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Support\Media\AllowedMimeTypes;

class DocumentUpload extends MediaUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->acceptedFileTypes(AllowedMimeTypes::documents());

        if (($maxSize = config('filament-support.uploads.documents.max_size')) !== null) {
            $this->maxSize($maxSize);
        }

        if (config('filament-support.uploads.documents.pdf_preview', false)) {
            $this->defaultView(fn (): string => $this->getPdfPreviewView());
        }
    }
}
