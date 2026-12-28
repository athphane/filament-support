<?php

namespace Athphane\FilamentSupport\Forms\Components\Concerns;

use Athphane\FilamentSupport\Enums\PublishStatuses;
use BackedEnum;
use InvalidArgumentException;

trait HasPublishStatuses
{
    protected BackedEnum $draftStatus = PublishStatuses::DRAFT;

    protected BackedEnum $publishedStatus = PublishStatuses::PUBLISHED;

    /** Use all cases of the supplied enum, retaining its Filament labels, colors and icons. */
    public function statuses(BackedEnum $draft, BackedEnum $published): static
    {
        if ($draft::class !== $published::class || $draft === $published) {
            throw new InvalidArgumentException('Draft and published must be distinct cases of the same enum.');
        }

        $this->draftStatus = $draft;
        $this->publishedStatus = $published;

        return $this->options($draft::class);
    }

    /** Choose the initial value only. Enforce publishing permissions when saving. */
    public function defaultUsingPublishPolicy(): static
    {
        return $this->default(static fn (self $component, ?string $model): BackedEnum => auth()->user()?->can('publish', $model)
            ? $component->publishedStatus
            : $component->draftStatus);
    }
}
