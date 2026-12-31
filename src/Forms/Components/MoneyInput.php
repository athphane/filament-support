<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Forms\Components\Casts\DecimalStringCast;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;
use InvalidArgumentException;

/** A numeric amount in the original currency units, without implicit rounding or conversion. */
class MoneyInput extends TextInput
{
    protected ?int $scale = 2;

    protected bool|Closure $allowsNegative = false;

    protected bool $preservesDecimals = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->numeric()
            ->inputMode('decimal')
            ->rule('numeric', static fn (self $component): bool => $component->preservesDecimals)
            ->rule('string', static fn (self $component): bool => $component->preservesDecimals)
            ->rule(
                'regex:/^[+-]?(?:[0-9]+(?:\\.[0-9]*)?|\\.[0-9]+)\\z/',
                static fn (self $component): bool => $component->preservesDecimals && $component->scale === null,
            )
            ->minValue(static fn (self $component): ?int => $component->evaluate($component->allowsNegative) ? null : 0)
            ->step(static fn (self $component): string => match ($component->scale) {
                null => 'any',
                0 => '1',
                default => '0.'.str_repeat('0', $component->scale - 1).'1',
            })
            ->rule(
                static fn (self $component): string => "decimal:0,{$component->scale}",
                static fn (self $component): bool => $component->scale !== null,
            );
    }

    /** Keep exact decimal strings from the model through Livewire and back to storage. */
    public function preserveDecimals(bool $condition = true): static
    {
        $this->preservesDecimals = $condition;

        return $this;
    }

    /** Avoid both browser number coercion and Filament's float cast in exact mode. */
    public function isNumeric(): bool
    {
        return ! $this->preservesDecimals && parent::isNumeric();
    }

    /** @return array<StateCast> */
    public function getDefaultStateCasts(): array
    {
        $casts = parent::getDefaultStateCasts();

        if ($this->preservesDecimals) {
            $casts[] = new DecimalStringCast;
        }

        return $casts;
    }

    /** Display a currency code or symbol using the native prefix. */
    public function currency(string|Closure|null $currency): static
    {
        return $this->prefix($currency);
    }

    /** Set the maximum number of fractional digits, or null for unrestricted numeric input. */
    public function scale(?int $scale): static
    {
        if ($scale !== null && $scale < 0) {
            throw new InvalidArgumentException('Money input scale must be zero or greater.');
        }

        $this->scale = $scale;

        return $this;
    }

    /** Allow negative amounts such as adjustments. An explicit minValue() takes precedence. */
    public function allowNegative(bool|Closure $condition = true): static
    {
        $this->allowsNegative = $condition;

        return $this;
    }
}
