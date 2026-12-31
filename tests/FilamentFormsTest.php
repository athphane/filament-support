<?php

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

it('applies the package defaults to Filament relationship selects', function (): void {
    $select = Select::make('project_owner_id');

    expect((string) $select->getLabel())->toBe('Project Owner')
        ->and($select->isNative())->toBeFalse();
});

it('preserves the exact password for both hashing and signing in', function (): void {
    $input = " \tsecret  ";
    $signup = TextInput::make('password')->password()->container(Schema::make())
        ->dehydrateStateUsing(fn (string $state): string => Hash::make($state));
    $login = TextInput::make('password')->password()->container(Schema::make());
    $hash = $signup->getStateToDehydrate($input)['password'];

    expect($login->mutateStateForValidation($input))->toBe($input)
        ->and(Hash::check($login->getStateToDehydrate($input)['password'], $hash))->toBeTrue()
        ->and(Hash::check(trim($input), $hash))->toBeFalse();
});

it('trims normal text consistently and allows an explicit opt out', function (): void {
    $input = " \tExample  ";
    $field = TextInput::make('name')->container(Schema::make());

    expect($field->mutateStateForValidation($input))->toBe('Example')
        ->and($field->getStateToDehydrate($input)['name'])->toBe('Example')
        ->and($field->trim(false)->getStateToDehydrate($input)['name'])->toBe($input)
        ->and(TextInput::make('secret')->type('password')->mutateStateForValidation($input))->toBe($input);
});
