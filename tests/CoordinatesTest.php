<?php

use Athphane\FilamentSupport\Forms\Components\Coordinate;
use Athphane\FilamentSupport\Infolists\Components\CoordinateMap;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

it('hydrates the named coordinate field and preserves zero values', function (string $component, mixed $input, array $expected, bool $fromRecord): void {
    $livewire = new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;

        public array $data = [];
    };

    $record = new class extends Model {};
    $record->setAttribute('coordinates', (object) ['latitude' => 99, 'longitude' => 88]);
    if ($fromRecord) {
        $record->setAttribute('location', $input);
    }

    $schema = Schema::make($livewire)
        ->model($record)
        ->statePath('data')
        ->components([$component::make('location')->defaultCoordinates(12, 13)]);

    if ($component === CoordinateMap::class) {
        // Filament skips infolist entries when filling editable fields.
        if (! $fromRecord) {
            $schema->constantState(['location' => $input]);
        }
        $schema->callAfterStateHydrated();
    } else {
        $schema->fill($fromRecord ? [] : ['location' => $input]);
    }

    expect($schema->getComponents()[0]->getState())->toBe($expected);
})->with([
    'form' => [Coordinate::class],
    'infolist' => [CoordinateMap::class],
])->with([
    'short keys' => [['lat' => 0, 'lng' => 73.5], ['lat' => 0, 'lng' => 73.5], false],
    'long keys' => [['latitude' => 0, 'longitude' => 10], ['lat' => 0, 'lng' => 10], false],
    'record object' => [(object) ['latitude' => 1, 'longitude' => 0], ['lat' => 1, 'lng' => 0], true],
    'record array' => [['lat' => 1, 'lng' => 0], ['lat' => 1, 'lng' => 0], true],
    'incomplete' => [['lat' => 0], ['lat' => 12.0, 'lng' => 13.0], false],
]);
