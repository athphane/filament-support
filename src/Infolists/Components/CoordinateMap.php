<?php

namespace Athphane\FilamentSupport\Infolists\Components;

use Athphane\FilamentSupport\Traits\HasCoordinateState;
use Filament\Infolists\Components\Entry;

class CoordinateMap extends Entry
{
    use HasCoordinateState;

    protected string $view = 'filament-support::infolists.components.coordinate-map';

    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(static function (self $component, mixed $state, mixed $record): void {
            $component->hydrateCoordinates($state, $record);
        });
    }
}
