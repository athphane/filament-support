<?php

namespace Athphane\FilamentSupport\Actions;

use Filament\Support\Icons\Heroicon;

class CreateResourceAction extends ResourceAction
{
    public static function getDefaultName(): string
    {
        return 'createResource';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon(Heroicon::Plus);
        $this->label(static fn (self $action): string => __('filament-actions::create.single.label', [
            'label' => $action->resource ? $action->resource::getModelLabel() : '',
        ]));
    }

    protected function canNavigate(): bool
    {
        return $this->resource::hasPage('create') && $this->resource::canCreate();
    }

    protected function resourceUrl(): string
    {
        return $this->resource::getUrl('create', $this->evaluate($this->parameters));
    }
}
