<?php

namespace Athphane\FilamentSupport\Support;

use BackedEnum;
use Filament\Actions\Action;
use Illuminate\Contracts\Support\Htmlable;

/** @internal Applies the standard action preset after Filament configures the concrete action. */
final class StandardActionDefaults
{
    /** @param array<class-string<Action>, string|BackedEnum|Htmlable|null> $icons */
    public static function apply(Action $action, array $icons): void
    {
        $icon = $icons[$action::class] ?? null;
        if ($icon === null) {
            return;
        }

        // Tables and groups attach after configuration. Returning null lets the
        // renderer supply its own contextual icon, including any registered alias.
        $action->icon(static function (Action $action) use ($icon): string|BackedEnum|Htmlable|null {
            if ($action->hasGroupedIcon() && ($action->getGroup() !== null || $action->getView() === Action::GROUPED_VIEW)) {
                return null;
            }

            if ($action->hasTableIcon() && $action->hasTable()) {
                return null;
            }

            return $icon;
        });
    }
}
