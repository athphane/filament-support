<?php

namespace Athphane\FilamentSupport\Tables\Filters;

use Filament\Tables\Filters\SelectFilter;

/** A searchable, preloaded filter configured through Filament's relationship() API. */
class RelationshipSelectFilter extends SelectFilter
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->searchable()->preload();
    }
}
