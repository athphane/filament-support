<?php

use Athphane\FilamentSupport\Forms\Components\Coordinate;
use Athphane\FilamentSupport\Infolists\Components\CoordinateMap;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

it('preserves saved coordinates during hydration', function (string $component): void {
    $livewire = new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;

        public array $data = [];
    };

    $coordinates = ['lat' => 0, 'lng' => 73.5];

    Schema::make($livewire)
        ->statePath('data')
        ->components([$component::make('coordinates')])
        ->fill(['coordinates' => $coordinates]);

    expect($livewire->data['coordinates'])->toBe($coordinates);
})->with([
    'form' => [Coordinate::class],
    'infolist' => [CoordinateMap::class],
]);
