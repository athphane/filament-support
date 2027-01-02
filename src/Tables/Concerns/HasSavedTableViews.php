<?php

namespace Athphane\FilamentSupport\Tables\Concerns;

use Athphane\FilamentSupport\Support\SavedViews\SavedView;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/** Add savedViewsAction() to the header actions of a ListRecords page. */
trait HasSavedTableViews
{
    /** @return Builder<Model> */
    protected function savedViews(): Builder
    {
        $panel = Filament::getCurrentPanel();
        abort_unless($panel !== null, 403);
        $userId = Filament::auth()->id();
        abort_unless($userId !== null && static::getResource()::canAccess(), 403);

        $tenant = Filament::getTenant();
        abort_if($panel->hasTenancy() && $tenant?->getKey() === null, 403);
        $resource = static::getResource();
        if ($tenant || $panel->getId() !== config('filament-support.saved_views.legacy_panel')) {
            $resource = hash('sha256', json_encode([
                $panel->getId(), $panel->getAuthGuard(), $resource, $tenant?->getMorphClass(), $tenant?->getKey(),
            ], JSON_THROW_ON_ERROR));
        }

        /** @var class-string<Model> $model */
        $model = config('filament-support.saved_views.model', SavedView::class);

        return $model::query()->withAttributes(['user_id' => $userId, 'resource' => $resource]);
    }

    protected function savedViewsAction(): ActionGroup
    {
        $picker = fn (): Select => Select::make('view')->label(__('Saved view'))->required()
            ->options(fn () => $this->savedViews()->orderBy('name')->pluck('name', 'id'));

        return ActionGroup::make([
            Action::make('saveView')->label(__('Save current view'))
                ->schema([TextInput::make('name')->label(__('Name'))->required()->maxLength(80)
                    ->helperText(__('Using an existing name replaces that view.'))])
                ->action(function (array $data): void {
                    $this->saveTableView($data['name']);
                    Notification::make()->title(__('View saved'))->success()->send();
                }),
            Action::make('applyView')->label(__('Apply saved view'))->schema([$picker()])
                ->action(fn (array $data) => $this->applyTableView($data['view'])),
            Action::make('deleteView')->label(__('Delete saved view'))->color('danger')
                ->schema([$picker()])->modalSubmitActionLabel(__('Delete'))
                ->action(fn (array $data) => $this->deleteTableView($data['view'])),
        ])->label(__('Saved views'))->button()->color('gray');
    }

    protected function saveTableView(string $name): void
    {
        $this->savedViews()->updateOrCreate(['name' => trim($name)], ['state' => [
            'activeTab' => $this->activeTab ?? null,
            ...$this->normalizeSavedTableState([
                'filters' => $this->tableFilters,
                'search' => $this->tableSearch,
                'columnSearches' => $this->tableColumnSearches,
                'sort' => $this->tableSort,
                'perPage' => $this->getTableRecordsPerPage(),
            ]),
        ]]);
    }

    protected function deleteTableView(int|string $id): void
    {
        $this->savedViews()->findOrFail($id)->delete();
    }

    protected function applyTableView(int|string $id): void
    {
        $state = $this->savedViews()->findOrFail($id)->getAttribute('state');
        $state = is_array($state) ? $state : [];

        if (property_exists($this, 'filterIds')) {
            $this->filterIds = '';
        }

        $tab = $state['activeTab'] ?? null;
        $this->activeTab = (is_string($tab) || is_int($tab)) && isset($this->getCachedTabs()[$tab])
            ? (string) $tab : $this->getDefaultActiveTab();
        $this->updatedActiveTab();

        $state = $this->normalizeSavedTableState($state);
        $this->tableFilters = $state['filters'];
        $this->tableSearch = $state['search'];
        $this->tableColumnSearches = $state['columnSearches'];
        $this->tableSort = $state['sort'];
        $this->tableRecordsPerPage = $state['perPage'];

        $this->fillReservedTableColumnSearchKeys();
        $this->updatedTableFilters();
        $this->updatedTableSearch();
        $this->updatedTableColumnSearches();
        $this->updatedTableSort();
        $this->updatedTableRecordsPerPage();
        $this->deselectAllTableRecords();
        $this->flushCachedTableRecords();
    }

    private function normalizeSavedTableState(array $state): array
    {
        $table = $this->getTable();
        $filters = is_array($state['filters'] ?? null) ? $state['filters'] : [];
        $searches = is_array($state['columnSearches'] ?? null) ? $state['columnSearches'] : [];
        $columnSearches = [];
        foreach ($table->getColumns() as $column) {
            $value = Arr::get($searches, $column->getName());
            if (is_string($value) && $column->isIndividuallySearchable() && ! $column->getCloneForRecord(null)->isHidden()) {
                Arr::set($columnSearches, $column->getName(), $value);
            }
        }

        $sort = $state['sort'] ?? null;
        [$column, $direction] = is_string($sort) ? array_pad(explode(':', $sort, 2), 2, 'asc') : ['', null];
        $size = $state['perPage'] ?? null;
        $perPage = null;
        if ($table->isPaginated()) {
            $perPage = $this->getDefaultTableRecordsPerPageSelectOption();
            foreach ($table->getPaginationPageOptions() as $option) {
                if ((is_string($size) || is_int($size)) && (string) $option === (string) $size) {
                    $perPage = $option;
                    break;
                }
            }
        }

        return [
            'filters' => array_filter(array_intersect_key($filters, $table->getFilters()), 'is_array'),
            'search' => is_string($state['search'] ?? null) && $table->isSearchable() ? $state['search'] : '',
            'columnSearches' => $columnSearches,
            'sort' => in_array($direction, ['asc', 'desc'], true) && $table->getSortableVisibleColumn($column) ? $sort : null,
            'perPage' => $perPage,
        ];
    }
}
