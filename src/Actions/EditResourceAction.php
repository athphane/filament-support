<?php

namespace Athphane\FilamentSupport\Actions;

use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditResourceAction extends ResourceAction
{
    public static function getDefaultName(): string
    {
        return 'editResource';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->icon(Heroicon::PencilSquare);
        $this->label(static fn (): string => __('filament-actions::edit.single.label'));
    }

    protected function canNavigate(): bool
    {
        $record = $this->getRecord();
        $model = $this->resource::getModel();

        return $record instanceof $model
            && $this->resource::hasPage('edit')
            && $this->resource::canEdit($record)
            && filled($this->routeKey($record));
    }

    protected function resourceUrl(): string
    {
        return $this->resource::getUrl('edit', [
            'record' => $this->routeKey($this->getRecord()),
        ] + $this->evaluate($this->parameters));
    }

    protected function routeKey(Model $record): mixed
    {
        $attribute = $this->resource::getRecordRouteKeyName();

        return $attribute === null ? $record->getRouteKey() : $record->getAttribute($attribute);
    }
}
