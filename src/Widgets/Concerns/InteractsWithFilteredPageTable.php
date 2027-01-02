<?php

namespace Athphane\FilamentSupport\Widgets\Concerns;

use Filament\Tables\Contracts\HasTable;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Livewire\Attributes\Reactive;
use LogicException;

trait InteractsWithFilteredPageTable
{
    use InteractsWithPageTable {
        getTablePageInstance as private reconstructTablePage;
    }

    #[Reactive]
    public mixed $filterIds = '';

    protected function getTablePageInstance(): HasTable
    {
        $cached = isset($this->cachedTablePageInstance);
        $page = $this->reconstructTablePage();

        if (! method_exists($page, 'syncWidgetSelectedRecords')) {
            throw new LogicException('The widget table page must use HasSelectedRecordsFilter.');
        }

        $page->syncWidgetSelectedRecords($this->filterIds, ! $cached);

        return $page;
    }
}
