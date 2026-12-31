<?php

namespace Athphane\FilamentSupport\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Auth\Access\Response;
use InvalidArgumentException;

abstract class ResourceAction extends Action
{
    /** @var class-string<FilamentResource>|null */
    protected ?string $resource = null;

    /** @var array<string, mixed>|Closure */
    protected array|Closure $parameters = [];

    /** Accept a resource class as shorthand for make()->resource(...). */
    public static function make(?string $name = null): static
    {
        if ($name !== null && is_subclass_of($name, FilamentResource::class)) {
            return parent::make()->resource($name);
        }

        return parent::make($name);
    }

    /** @param class-string<FilamentResource> $resource */
    public function resource(string $resource): static
    {
        if (! is_subclass_of($resource, FilamentResource::class)) {
            throw new InvalidArgumentException('Expected a Filament resource class.');
        }

        $this->resource = $resource;

        return $this;
    }

    /** @param array<string, mixed>|Closure $parameters */
    public function parameters(array|Closure $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->openUrlInNewTab();
        $this->url(static fn (self $action): string => $action->resourceUrl());
    }

    protected function canAccessResource(): bool
    {
        return $this->resource !== null
            && $this->resource::canAccess()
            && $this->canNavigate();
    }

    protected function resolveIsAuthorized(): bool
    {
        return $this->canAccessResource() && parent::resolveIsAuthorized();
    }

    public function getAuthorizationResponse(): Response
    {
        if (! $this->canAccessResource()) {
            return Response::deny();
        }

        if ($this->authorization === null && ! $this->getHasActionsLivewire()) {
            return Response::allow();
        }

        return parent::getAuthorizationResponse();
    }

    public function getUrl(): ?string
    {
        return $this->isAuthorized() ? parent::getUrl() : null;
    }

    abstract protected function canNavigate(): bool;

    abstract protected function resourceUrl(): string;
}
