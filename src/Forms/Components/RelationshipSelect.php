<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Filament\Forms\Components\Select;

/** A searchable, preloaded select configured through Filament's relationship() API. */
class RelationshipSelect extends Select
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->searchable()->preload();
    }
}
