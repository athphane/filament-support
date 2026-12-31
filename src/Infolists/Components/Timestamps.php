<?php

namespace Athphane\FilamentSupport\Infolists\Components;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;

/** Read-only creation and update timestamps for forms and infolists. */
class Timestamps extends Group
{
    protected string $createdAttribute = 'created_at';

    protected string $updatedAttribute = 'updated_at';

    protected ?string $createdLabel = null;

    protected ?string $updatedLabel = null;

    protected bool $relative = false;

    protected string|Closure|null $timestampFormat = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema(static fn (self $component): array => [
            $component->timestampEntry($component->createdAttribute, $component->createdLabel ?? __('Created')),
            $component->timestampEntry($component->updatedAttribute, $component->updatedLabel ?? __('Updated')),
        ]);
    }

    /** Set the creation and update attribute names. */
    public function attributes(string $created, string $updated): static
    {
        $this->createdAttribute = $created;
        $this->updatedAttribute = $updated;

        return $this;
    }

    /** Override both localized entry labels. */
    public function labels(string $created, string $updated): static
    {
        $this->createdLabel = $created;
        $this->updatedLabel = $updated;

        return $this;
    }

    /** Display both entries as relative times. */
    public function since(): static
    {
        $this->relative = true;

        return $this;
    }

    /** Use absolute timestamps, optionally overriding the schema's default format. */
    public function dateTime(string|Closure|null $format = null): static
    {
        $this->relative = false;
        $this->timestampFormat = $format;

        return $this;
    }

    /** Hide both timestamps during the create operation. */
    public function hiddenOnCreate(): static
    {
        return $this->hiddenOn('create');
    }

    protected function timestampEntry(string $attribute, string $label): TextEntry
    {
        $entry = TextEntry::make($attribute)->label($label);

        return $this->relative ? $entry->since() : $entry->dateTime($this->timestampFormat);
    }
}
