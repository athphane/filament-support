<?php

use Livewire\Livewire;

require_once __DIR__.'/Fixtures/Selection.php';

beforeEach(fn () => prepareSelectionTable());

it('combines URL selection with dates and keeps the original scope after clearing or selecting', function (): void {
    Livewire::withQueryParams(['filter_ids' => '1,2,3', 'filters' => ['created_at' => ['date_from' => '2026-01-02']]])
        ->test(SelectedExampleTable::class)
        ->assertSeeHtml('>2</div>')
        ->callTableAction('clear-filter-ids')
        ->assertSeeHtml('>2,4</div>')
        ->callTableBulkAction('filter', [4])
        ->assertSeeHtml('>4</div>');
});

it('syncs selected IDs with a widget alongside native filters without adding toolbar actions', function (): void {
    $page = Livewire::withQueryParams(['filter_ids' => '1,2,3', 'filters' => ['created_at' => ['date_from' => '2026-01-02']]])
        ->test(SelectedExampleTable::class)->instance();
    if (! $page instanceof SelectedExampleTable) {
        throw new LogicException('Expected the mounted table page.');
    }
    $data = $page->getWidgetData();
    expect($data['filterIds'])->toBe('1,2,3');

    $widget = new FilteredStats;
    $widget->fill($data);
    expect($widget->ids())->toBe([2])
        ->and($widget->ids())->toBe([2])
        ->and($widget->tablePage()->getTable()->getToolbarActions())->toBeEmpty();

    $widget->filterIds = ['malformed'];
    expect($widget->ids())->toBe([]);
    $widget->filterIds = '';
    expect($widget->ids())->toBe([2, 4]);
});

it('rejects widget pages that cannot enforce the selected records constraint', function (): void {
    $widget = new class extends FilteredStats
    {
        protected function getTablePage(): string
        {
            return ExampleTable::class;
        }
    };

    expect(fn () => $widget->ids())->toThrow(LogicException::class, 'The widget table page must use HasSelectedRecordsFilter.');
});
