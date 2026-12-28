<?php

namespace Athphane\FilamentSupport\Forms\Components\Concerns;

use Asmit\FilamentUpload\FilamentUploadServiceProvider;
use LogicException;

trait HasPdfPreview
{
    /** Load the optional PDF viewer for this field only. */
    public function enablePdfPreview(int $height = 400, bool $toolbar = false, int $zoomLevel = 100): static
    {
        return $this->defaultView($this->getPdfPreviewView())->viewData([
            'pdfPreviewHeight' => $height,
            'pdfToolbar' => $toolbar,
            'pdfZoomLevel' => $zoomLevel,
        ]);
    }

    /** Use the native upload renderer even when the project enables PDF previews. */
    public function disablePdfPreview(): static
    {
        return $this->defaultView(null);
    }

    protected function getPdfPreviewView(): string
    {
        if (! class_exists(FilamentUploadServiceProvider::class)) {
            throw new LogicException('PDF previews require asmit/filament-upload. Run composer require asmit/filament-upload:^2.0 and php artisan filament:assets.');
        }

        return 'filament-support::forms.components.pdf-file-upload';
    }
}
