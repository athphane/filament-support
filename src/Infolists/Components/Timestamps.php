<?php

namespace Athphane\FilamentSupport\Infolists\Components;

use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Support\Concerns\HasPlaceholder;
use Illuminate\Contracts\Support\Htmlable;

/** Read-only creation and update timestamps for forms and infolists. */
class Timestamps extends Group
{
    use HasPlaceholder;

    protected bool $updatedFirst = false;

    protected ?Closure $configureCreated = null;

    protected ?Closure $configureUpdated = null;

    protected string $createdAttribute = 'created_at';

    protected string $updatedAttribute = 'updated_at';

    protected ?string $createdLabel = null;

    protected ?string $updatedLabel = null;

    protected bool $relative = false;

    protected string|Closure|null $timestampFormat = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema(static function (self $component): array {
            $created = $component->timestampEntry($component->createdAttribute, $component->createdLabel ?? __('Created'));
            $updated = $component->timestampEntry($component->updatedAttribute, $component->updatedLabel ?? __('Updated'));

            if ($component->configureCreated) {
                ($component->configureCreated)($created);
            }
            if ($component->configureUpdated) {
                ($component->configureUpdated)($updated);
            }

            return $component->updatedFirst ? [$updated, $created] : [$created, $updated];
        });
    }

    /** Resolve the shared placeholder in the creation entry's context, independent of display order. */
    public function getPlaceholder(): string|Htmlable|null
    {
        if (! $this->placeholder instanceof Closure) {
            return $this->placeholder;
        }

        $entry = $this->timestampEntry($this->createdAttribute, $this->createdLabel ?? __('Created'));
        if ($this->hasContainer()) {
            $entry->container($this->getContainer());
        }

        return $entry->getPlaceholder();
    }

    /** Display the update time before the creation time. */
    public function updatedFirst(bool $condition = true): static
    {
        $this->updatedFirst = $condition;

        return $this;
    }

    /** @param Closure(TextEntry): mixed $callback */
    public function createdUsing(Closure $callback): static
    {
        $this->configureCreated = $callback;

        return $this;
    }

    /** @param Closure(TextEntry): mixed $callback */
    public function updatedUsing(Closure $callback): static
    {
        $this->configureUpdated = $callback;

        return $this;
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
        if ($this->placeholder !== null) {
            $entry->placeholder($this->placeholder);
        }

        return $this->relative ? $entry->since() : $entry->dateTime($this->timestampFormat);
    }
}
