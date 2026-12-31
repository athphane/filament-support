<?php

namespace Athphane\FilamentSupport\Forms\Components\Casts;

use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

/** @internal Keep large integers out of JavaScript's numeric representation. */
final class DecimalStringCast implements StateCast
{
    public function get(mixed $state): mixed
    {
        if (blank($state)) {
            return null;
        }

        // Leave invalid input (including already-rounded floats) for validation.
        return is_int($state) ? (string) $state : $state;
    }

    public function set(mixed $state): mixed
    {
        return $this->get($state);
    }
}
