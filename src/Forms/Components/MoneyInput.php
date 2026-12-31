<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Closure;
use Filament\Forms\Components\TextInput;
use InvalidArgumentException;

/** A numeric amount in the original currency units, without implicit rounding or conversion. */
class MoneyInput extends TextInput
{
    protected ?int $scale = 2;

    protected bool|Closure $allowsNegative = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->numeric()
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
