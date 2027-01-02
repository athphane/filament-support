<?php

namespace Athphane\FilamentSupport\Modifiers;

use Athphane\FilamentSupport\Support\ExternalLink;
use BackedEnum;
use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Contracts\HasLabel;
use UnitEnum;

class FilamentInfolists
{
    public static function call(): void
    {
        if (! TextEntry::hasMacro('externalLink')) {
            TextEntry::macro('externalLink', function (string|Closure|null $url = null): TextEntry {
                ExternalLink::apply($this, $url);

                return $this;
            });
        }

        TextEntry::configureUsing(function (TextEntry $component) {
            return $component
                ->label(str($component->getLabel())->title());
        });

        TextEntry::macro('enum', function (): TextEntry {
            return $this
                ->formatStateUsing(static function (mixed $state): mixed {
                    return match (true) {
                        is_object($state) && is_callable([$state, 'label']) => $state->label() ?? $state,
                        $state instanceof HasLabel => $state->getLabel(),
                        $state instanceof BackedEnum => $state->value,
                        $state instanceof UnitEnum => $state->name,
                        default => $state,
                    };
                })
                ->badge()
                // Filament resolves HasColor when no legacy color is supplied.
                ->color(static fn (mixed $state): mixed => is_object($state) && is_callable([$state, 'color']) ? $state->color() : null);
        });
    }
}
