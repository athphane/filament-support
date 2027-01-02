<?php

namespace Athphane\FilamentSupport\Support;

use Filament\Facades\Filament;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use InvalidArgumentException;

/** Resolve an authorized record link in the current panel without caching policy decisions. */
final class ResourceUrlResolver
{
    /** @var class-string<FilamentResource>|null */
    private ?string $resource = null;

    private string $page = 'view';

    private ?string $fallback = null;

    private array $parameters = [];

    private function __construct(private readonly ?Model $record) {}

    /** Discover the resource for this model when the URL is resolved. */
    public static function for(?Model $record): self
    {
        return new self($record);
    }

    /** @param class-string<FilamentResource> $resource */
    public function resource(string $resource): self
    {
        if (! is_subclass_of($resource, FilamentResource::class)) {
            throw new InvalidArgumentException('Expected a Filament resource class.');
        }

        $this->resource = $resource;

        return $this;
    }

    /** Request a view link (the default). */
    public function view(): self
    {
        return $this->page('view');
    }

    /** Request an edit link. */
    public function edit(): self
    {
        return $this->page('edit');
    }

    /** Choose a page with a known record policy. */
    public function page(string $page): self
    {
        if (! in_array($page, ['view', 'edit'], true)) {
            throw new InvalidArgumentException('Record pages must be view or edit.');
        }

        $this->page = $page;

        return $this;
    }

    /** Allow an authorized view link when editing is unavailable. */
    public function fallbackToView(): self
    {
        $this->fallback = 'view';

        return $this;
    }

    /** Allow an authorized edit link when viewing is unavailable. */
    public function fallbackToEdit(): self
    {
        $this->fallback = 'edit';

        return $this;
    }

    /** @param array<string, mixed> $parameters Additional route parameters, such as a parent record. */
    public function parameters(array $parameters): self
    {
        $this->parameters = $parameters;

        return $this;
    }

    /** Return null when the record cannot be linked. */
    public function resolve(): ?string
    {
        $record = $this->record;
        if ($record === null || ! app()->bound('filament') || ! ($panel = Filament::getCurrentPanel())) {
            return null;
        }

        $resource = $this->resource ?? $panel->getModelResource($record);
        if ($resource === null || ($this->resource !== null && ! is_a($record, $resource::getModel()))) {
            return null;
        }

        return self::resolveForResource($resource, $record, $this->page, $this->fallback, $this->parameters);
    }

    /**
     * @internal The caller has already resolved the model's resource in the current panel.
     *
     * @param  class-string<FilamentResource>  $resource
     */
    public static function resolveForResource(string $resource, Model $record, string $page, ?string $fallback = null, array $parameters = []): ?string
    {
        if (! $resource::canAccess()) {
            return null;
        }

        $attribute = $resource::getRecordRouteKeyName();
        $key = $attribute === null ? $record->getRouteKey() : $record->getAttribute($attribute);
        if (blank($key)) {
            return null;
        }

        if (! self::canNavigate($resource, $page, $record)) {
            if ($fallback === null || $fallback === $page || ! self::canNavigate($resource, $fallback, $record)) {
                return null;
            }

            $page = $fallback;
        }

        try {
            return $resource::getUrl($page, ['record' => $key] + $parameters);
        } catch (UrlGenerationException) {
            // Nested resources can require a parent key unavailable on this row.
            return null;
        }
    }

    /** @param class-string<FilamentResource> $resource */
    private static function canNavigate(string $resource, string $page, Model $record): bool
    {
        return $resource::hasPage($page) && match ($page) {
            'view' => $resource::canView($record),
            'edit' => $resource::canEdit($record),
            default => false,
        };
    }
}
