<?php

use Athphane\FilamentSupport\Forms\Components\MoneyInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Validator;

it('validates nonnegative amounts with at most two fractional digits by default', function (mixed $value, bool $valid): void {
    $field = MoneyInput::make('price')->container(Schema::make());
    $validator = Validator::make(['price' => $field->mutateStateForValidation($value)], ['price' => $field->getValidationRules()]);

    expect($validator->passes())->toBe($valid);
})->with([
    'empty' => [null, true],
    'zero' => ['0', true],
    'fraction' => ['12.3', true],
    'two decimals' => ['12.34', true],
    'too precise' => ['12.345', false],
    'negative' => ['-0.01', false],
    'invalid' => ['USD', false],
]);

it('uses the native numeric value and a dynamic display prefix', function (): void {
    $field = MoneyInput::make('adjustment')->container(Schema::make())->currency('MVR');

    expect($field->getPrefixLabel())->toBe('MVR')
        ->and($field->getMinValue())->toBe(0)
        ->and($field->getStep())->toBe('0.01')
        ->and($field->getStateToDehydrate(null))->toBe(['adjustment' => null]);

    $field->currency(fn (MoneyInput $component): string => $component->getName() === 'adjustment' ? 'USD' : 'MVR')
        ->allowNegative()->scale(3);

    expect($field->getPrefixLabel())->toBe('USD')
        ->and($field->getMinValue())->toBeNull()
        ->and($field->getStep())->toBe('0.001')
        ->and(Validator::make(['adjustment' => '-1.234'], ['adjustment' => $field->getValidationRules()])->passes())->toBeTrue()
        ->and($field->getStateToDehydrate('-1.234'))->toBe(['adjustment' => -1.234]);
});

it('can require whole amounts or opt out of decimal limits', function (): void {
    $field = MoneyInput::make('price')->container(Schema::make())->scale(0)->required();

    expect($field->getStep())->toBe('1')
        ->and(Validator::make(['price' => '5.5'], ['price' => $field->getValidationRules()])->fails())->toBeTrue()
        ->and(Validator::make(['price' => '5'], ['price' => $field->getValidationRules()])->passes())->toBeTrue();

    $field->scale(null);

    expect($field->getStep())->toBe('any')
        ->and(Validator::make(['price' => '5.1234'], ['price' => $field->getValidationRules()])->passes())->toBeTrue()
        ->and(Validator::make(['price' => null], ['price' => $field->getValidationRules()])->fails())->toBeTrue();
});

it('rejects a negative decimal scale', function (): void {
    MoneyInput::make('price')->scale(-1);
})->throws(InvalidArgumentException::class);
