<?php

namespace Athphane\FilamentSupport\Traits;

use Filament\Resources\Resource;

/** @mixin Resource */
trait HasFilteredResourceUrls
{
    /**
     * Pass single values directly or supply a filter's full form state.
     *
     * @param  array<string, mixed>  $filters
     */
    public static function getUrlWithFilters(array $filters): string
    {
        return static::getUrl('index', [
            'filters' => array_map(
                static fn (mixed $state): array => is_array($state) ? $state : ['value' => $state],
                $filters,
            ),
        ]);
    }
}
