<?php

namespace Athphane\FilamentSupport\Support;

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/** @internal Shared behavior for externalLink() on text entries and columns. */
final class ExternalLink
{
    public static function apply(TextEntry|TextColumn $target, string|Closure|null $url): void
    {
        // Filament injects the current (possibly cloned) instance by name.
        $target->url($target instanceof TextEntry
            ? static fn (TextEntry $component, mixed $state, ?Model $relatedRecord): ?string => self::resolve($component, $url, $state, $relatedRecord)
            : static fn (TextColumn $column, mixed $state, ?Model $relatedRecord): ?string => self::resolve($column, $url, $state, $relatedRecord))
            ->openUrlInNewTab()
            ->icon($target instanceof TextEntry
                ? static fn (TextEntry $component, mixed $state, ?Model $relatedRecord) => self::icon($component, $state, $relatedRecord)
                : static fn (TextColumn $column, mixed $state, ?Model $relatedRecord) => self::icon($column, $state, $relatedRecord))
            ->iconPosition(IconPosition::After);
    }

    private static function icon(TextEntry|TextColumn $target, mixed $state, ?Model $relatedRecord): mixed
    {
        return $target->getUrl($state, $relatedRecord) === null
            ? false
            : app(ActionIconResolver::class)->resolveAppearance(ActionAppearance::OpenExternal);
    }

    private static function resolve(TextEntry|TextColumn $target, string|Closure|null $url, mixed $state, ?Model $relatedRecord): ?string
    {
        $value = $url === null ? $state : $target->evaluate($url, compact('state', 'relatedRecord'));

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value, ' ');
        if (! preg_match('~^https?://~i', $value)) {
            if (! preg_match('~^[a-z0-9-]+(?:\.[a-z0-9-]+)+(?::[0-9]+)?(?:[/?#]|$)~i', $value)) {
                return null;
            }

            $value = 'https://'.$value;
        }

        return parse_url($value, PHP_URL_USER) === null ? SafeUrl::resolve($value) : null;
    }
}
