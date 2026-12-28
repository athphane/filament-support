<?php

namespace Athphane\FilamentSupport\Support;

use Filament\Panel;
use Filament\Support\Enums\Platform;

final class GlobalSearchShortcuts
{
    /** Bind global search on this panel and resolve the hint for each request. */
    public static function apply(Panel $panel): Panel
    {
        return $panel
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldSuffix(static fn (): ?string => match (request()->userAgent() ? Platform::detect() : Platform::Other) {
                Platform::Windows, Platform::Linux => 'CTRL+K',
                Platform::Mac => '⌘K',
                default => null,
            });
    }
}
