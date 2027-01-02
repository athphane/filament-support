<?php

namespace Athphane\FilamentSupport\Tables\Concerns;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/** Add this trait to a Filament ListRecords page backed by Eloquent. */
trait HasSelectedRecordsFilter
{
    #[Url(as: 'filter_ids', except: '')]
    public mixed $filterIds = '';

    protected function getSelectedRecordsFilterLimit(): int
    {
        return 100;
    }

    #[Unexposed]
    public function bootedHasSelectedRecordsFilter(): void
    {
        $this->configureSelectedRecordsQuery();

        $this->getTable()
            ->pushToolbarActions([
                BulkAction::make('filter')
                    ->label(__('Filter selected records'))
                    ->fetchSelectedRecords(false)
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        if ($records->count() > $this->getSelectedRecordsFilterLimit()) {
                            Notification::make()
                                ->warning()
                                ->title(__('Select at most :limit records.', ['limit' => $this->getSelectedRecordsFilterLimit()]))
                                ->send();

                            return;
                        }

                        if ($records->isNotEmpty()) {
                            $this->setSelectedRecordsFilter($records->implode(','));
                        }
                    }),
                Action::make('clear-filter-ids')
                    ->label(__('Clear record filter'))
                    ->icon('heroicon-s-x-mark')
                    ->visible(fn (): bool => $this->filterIds !== '')
                    ->action(fn () => $this->setSelectedRecordsFilter('')),
            ]);
    }

    /** @internal Synchronize a widget's reconstructed page without registering toolbar actions. */
    #[Unexposed]
    public function syncWidgetSelectedRecords(mixed $ids, bool $initial): void
    {
        if ($initial) {
            $this->configureSelectedRecordsQuery();
        }

        if ($this->filterIds !== $ids) {
            $this->filterIds = $ids;
            $this->flushCachedTableRecords();
        }
    }

    private function configureSelectedRecordsQuery(): void
    {
        $this->getTable()->modifyQueryUsing(fn (Builder $query): Builder => $this->applySelectedRecordsFilter($query));
    }

    private function setSelectedRecordsFilter(string $ids): void
    {
        $this->filterIds = $ids;
        $this->flushCachedTableRecords();
        $this->resetPage();
    }

    protected function applySelectedRecordsFilter(Builder $query): Builder
    {
        if ($this->filterIds === '') {
            return $query;
        }

        $limit = $this->getSelectedRecordsFilterLimit();
        if (! is_int($this->filterIds) && ! is_string($this->filterIds)) {
            return $query->whereKey([]);
        }

        $keys = explode(',', (string) $this->filterIds, $limit + 1);
        if (count($keys) > $limit) {
            return $query->whereKey([]);
        }

        foreach ($keys as $key) {
            if (! $this->isValidSelectedRecordKey($query->getModel(), $key)) {
                return $query->whereKey([]);
            }
        }

        return $query->whereKey($keys);
    }

    protected function isValidSelectedRecordKey(Model $model, string $key): bool
    {
        if (in_array($model->getKeyType(), ['int', 'integer'], true)) {
            return (string) (int) $key === $key;
        }

        if (in_array(HasUuids::class, class_uses_recursive($model), true)) {
            return Str::isUuid($key);
        }

        return (bool) preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $key);
    }
}
