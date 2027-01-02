<?php

namespace Athphane\FilamentSupport\Modifiers;

use Athphane\FilamentSupport\Support\ExternalLink;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\IconPosition;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FilamentTables
{
    public static function call(): void
    {
        if (! TextColumn::hasMacro('externalLink')) {
            TextColumn::macro('externalLink', function (string|Closure|null $url = null): TextColumn {
                ExternalLink::apply($this, $url);

                return $this;
            });
        }

        // Make sure all table columns are in title case
        TextColumn::configureUsing(function (TextColumn $column) {
            $column->label(str($column->getLabel())->title());
        });

        // Make all table filter select fields non-native
        SelectFilter::configureUsing(function (SelectFilter $filter) {
            $filter->native(false);
        });

        if (! Column::hasMacro('hiddenOnRelationManager')) {
            Column::macro('hiddenOnRelationManager', function (string|array $relationManager): Column {
                return $this->hiddenOn($relationManager);
            });
        }

        // TextColumn::macro('defaultMoney', function () {
        //     return $this->money(settings('app', 'currency'));
        // });

        Tab::macro('iconStart', function () {
            return $this->iconPosition(IconPosition::Before);
        });

        Tab::macro('iconEnd', function () {
            return $this->iconPosition(IconPosition::After);
        });

        Tab::configureUsing(function (Tab $tab) {
            return $tab->iconPosition(IconPosition::After);
        });

        EditAction::configureUsing(function (EditAction $action) {
            return $action->color('amber');
        });

        DeleteAction::configureUsing(function (DeleteAction $action) {
            return $action->color('danger');
        });

        Table::configureUsing(function (Table $table) {
            return $table->deferFilters();
        });
    }
}
