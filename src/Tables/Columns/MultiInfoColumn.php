<?php

namespace Athphane\FilamentSupport\Tables\Columns;

use Closure;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Concerns\CanWrap;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Column;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;

/** Display two lines of content or a pair of related records. */
class MultiInfoColumn extends Column
{
    use CanWrap;

    protected string $view = 'filament-support::tables.columns.multi-info-column';

    /** @var array{string, string}|null */
    protected ?array $relationships = null;

    /** @var array{?string, ?string} */
    protected array $relationshipPages = ['edit', 'edit'];

    protected bool $viewWhenEditDenied = false;

    /** @var array{string, string} */
    protected array $titleAttributes = ['name', 'name'];

    protected string|Htmlable|Closure|null $rowOne = null;

    protected string|Htmlable|Closure|null $rowTwo = null;

    protected string|Htmlable|Closure|null $description = null;

    protected FontWeight|string|Closure|null $rowOneWeight = null;

    protected FontWeight|string|Closure|null $rowTwoWeight = null;

    /** Display two to-one relationships with independent resource links. */
    public function relationships(string $primary, string $secondary): static
    {
        $this->relationships = [$primary, $secondary];

        // The table must not wrap the two links in another anchor.
        return $this->disabledClick();
    }

    /** Choose edit, view or null (plain text) independently for each row. */
    public function relationshipPages(?string $primary, ?string $secondary = 'edit'): static
    {
        foreach ([$primary, $secondary] as $page) {
            if (! in_array($page, ['edit', 'view', null], true)) {
                throw new InvalidArgumentException('Relationship pages must be edit, view or null.');
            }
        }

        $this->relationshipPages = [$primary, $secondary];

        return $this;
    }

    /** Allow an authorized view link when editing is unavailable. */
    public function viewWhenEditDenied(bool $condition = true): static
    {
        $this->viewWhenEditDenied = $condition;

        return $this;
    }

    /** @param class-string<resource> $resource */
    protected function relationshipUrl(string $resource, Model $model, ?string $page): ?string
    {
        if ($page === null || ! $resource::canAccess()) {
            return null;
        }

        $attribute = $resource::getRecordRouteKeyName();
        $key = $attribute === null ? $model->getRouteKey() : $model->getAttribute($attribute);
        if (blank($key)) {
            return null;
        }

        if ($page === 'edit' && $resource::hasPage('edit') && $resource::canEdit($model)) {
            return $resource::getUrl('edit', ['record' => $key]);
        }

        if (($page === 'view' || $this->viewWhenEditDenied) && $resource::hasPage('view') && $resource::canView($model)) {
            return $resource::getUrl('view', ['record' => $key]);
        }

        return null;
    }

    /** Select the display attribute for each related record. */
    public function titleAttributes(string $primary = 'name', string $secondary = 'name'): static
    {
        $this->titleAttributes = [$primary, $secondary];

        return $this;
    }

    /** Override the primary line, which defaults to the column state. */
    public function rowOne(string|Htmlable|Closure|null $rowOne): static
    {
        $this->rowOne = $rowOne;

        return $this;
    }

    /** Set the secondary line. */
    public function rowTwo(string|Htmlable|Closure|null $rowTwo): static
    {
        $this->rowTwo = $rowTwo;

        return $this;
    }

    /** Replace the secondary line with a muted, unlinked description. */
    public function description(string|Htmlable|Closure|null $description): static
    {
        $this->description = $description;

        return $this;
    }

    /** Set the primary line's font weight. */
    public function rowOneWeight(FontWeight|string|Closure|null $weight): static
    {
        $this->rowOneWeight = $weight;

        return $this;
    }

    /** Set the secondary line's font weight. */
    public function rowTwoWeight(FontWeight|string|Closure|null $weight): static
    {
        $this->rowTwoWeight = $weight;

        return $this;
    }

    /** Preserve eager-loading constraints applied by the application. */
    public function applyEagerLoading(Builder|Relation $query): Builder|Relation
    {
        $existing = $query->getEagerLoads();

        if ($this->relationships === null) {
            $query = parent::applyEagerLoading($query);
        } else {
            $query->with($this->description === null ? $this->relationships : [$this->relationships[0]]);
        }

        // Eloquent adds unconstrained parent entries for dotted paths. Keep the original callbacks.
        $query->setEagerLoads($existing + $query->getEagerLoads());

        return $query;
    }

    /**
     * @return array<int, array{text: mixed, url: ?string, icon: mixed, weight: ?string, description: bool}>
     */
    public function getRows(): array
    {
        $rows = [];

        foreach ([$this->rowOne, $this->rowTwo] as $index => $content) {
            $description = $index === 1 && $this->description !== null;
            $relationship = $description ? null : ($this->relationships[$index] ?? null);
            $model = $relationship === null ? null : data_get($this->getRecord(), $relationship);
            $text = match (true) {
                $description => $this->evaluate($this->description),
                $relationship !== null => data_get($model, $this->titleAttributes[$index]),
                $index === 0 && $content === null => $this->getState(),
                default => $this->evaluate($content),
            };

            if (blank($text)) {
                continue;
            }

            $url = $icon = null;
            if ($model instanceof Model && ($resource = Filament::getCurrentPanel()?->getModelResource($model))) {
                $icon = $resource::getNavigationIcon();

                $url = $this->relationshipUrl($resource, $model, $this->relationshipPages[$index]);
            }

            $weight = $this->evaluate($index === 0 ? $this->rowOneWeight : $this->rowTwoWeight);
            $weight = $weight instanceof FontWeight ? $weight : FontWeight::tryFrom($weight ?? '');
            $rows[] = ['text' => $text, 'url' => $url, 'icon' => $icon, 'weight' => $weight?->value, 'description' => $description];
        }

        return $rows;
    }
}
