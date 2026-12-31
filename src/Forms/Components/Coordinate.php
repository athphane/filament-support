<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Traits\HasCoordinateState;
use Filament\Forms\Components\Field;

class Coordinate extends Field
{
    use HasCoordinateState;

    protected string $view = 'filament-support::forms.components.coordinate';

    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(static function (self $component, mixed $state, mixed $record): void {
            $component->hydrateCoordinates($state, $record);
        });

        $this->dehydrated(true);
    }
}
