<?php

use Athphane\FilamentSupport\Forms\Components\MoneyInput;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\LivewireServiceProvider;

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

function decimalMoneySchema(MoneyInput $field): Schema
{
    app()->register(LivewireServiceProvider::class);
    $livewire = new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;

        public array $data = [];
    };

    return Schema::make($livewire)->statePath('data')->components([$field]);
}

it('preserves decimal strings during hydration and validated submission', function (): void {
    $field = MoneyInput::make('price')->preserveDecimals()->allowNegative();
    $schema = decimalMoneySchema($field);

    $schema->fill(['price' => '100000000000000.01']);
    expect($field->getType())->toBe('text')
        ->and($field->getInputMode())->toBe('decimal')
        ->and($field->getRawState())->toBe('100000000000000.01')
        ->and($schema->getState())->toBe(['price' => '100000000000000.01']);

    foreach (['100000000000000.02', '-12345678901234567890.10', '0.00', '0', null] as $value) {
        $field->rawState($value);
        expect($schema->getState())->toBe(['price' => $value]);
    }

    $schema->fill(['price' => PHP_INT_MAX]);
    expect($field->getRawState())->toBe((string) PHP_INT_MAX)
        ->and($schema->getState())->toBe(['price' => (string) PHP_INT_MAX]);

    $field->rawState('');
    expect($schema->getState())->toBe(['price' => null]);
});

it('retains custom precision, trimming and character stripping in exact mode', function (): void {
    $field = MoneyInput::make('price')->scale(null)->preserveDecimals()->stripCharacters(',');
    $schema = decimalMoneySchema($field);
    $schema->fill(['price' => ' 1,000.12345678901234567890 ']);

    expect($schema->getState())->toBe(['price' => '1000.12345678901234567890']);
});

it('rejects invalid exact amounts on submission', function (mixed $value, ?int $scale): void {
    $field = MoneyInput::make('price')->preserveDecimals()->scale($scale);
    $schema = decimalMoneySchema($field);
    $schema->fill(['price' => $value]);

    expect(fn () => $schema->getState())->toThrow(ValidationException::class);
})->with([
    'negative' => ['-0.01', 2],
    'too precise' => ['100000000000000.001', 2],
    'invalid' => ['abc', 2],
    'fractional' => ['0.1', 0],
    'exponent' => ['1e10', null],
    'lossy float' => [1.23, 2],
]);

it('can restore native number handling', function (): void {
    $field = MoneyInput::make('price')->preserveDecimals()->preserveDecimals(false);
    $schema = decimalMoneySchema($field);
    $schema->fill(['price' => '1.20']);

    expect($field->getType())->toBe('number')
        ->and($schema->getState())->toBe(['price' => 1.2]);
});
