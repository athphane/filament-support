<?php

use Athphane\FilamentSupport\Enums\PublishStatuses;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

enum LegacyEntryStatus
{
    case Draft;

    public function label(): string
    {
        return 'Working draft';
    }

    public function color(): string
    {
        return 'gray';
    }
}

it('formats native and legacy enum entries without assuming scalar values are objects', function (mixed $state, mixed $label, ?string $color): void {
    $entry = TextEntry::make('status')->container(Schema::make())->enum();

    expect($entry->formatState($state))->toBe($label)
        ->and($entry->getColor($state))->toBe($color)
        ->and($entry->isBadge())->toBeTrue();
})->with([
    'native' => [PublishStatuses::PENDING, 'Pending Review', 'info'],
    'legacy' => [LegacyEntryStatus::Draft, 'Working draft', 'gray'],
    'string' => ['pending', 'pending', null],
    'int' => [0, 0, null],
    'null' => [null, null, null],
]);
