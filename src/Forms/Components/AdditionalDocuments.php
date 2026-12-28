<?php

namespace Athphane\FilamentSupport\Forms\Components;

class AdditionalDocuments extends DocumentUpload
{
    public static function getDefaultName(): ?string
    {
        return 'additional_documents';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->multiple()
            ->reorderable()
            ->panelLayout('grid');
    }
}
