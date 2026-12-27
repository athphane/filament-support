<?php

use Filament\Forms\Components\Select;

it('applies the package defaults to Filament relationship selects', function (): void {
    $select = Select::make('project_owner_id');

    expect((string) $select->getLabel())->toBe('Project Owner')
        ->and($select->isNative())->toBeFalse();
});
