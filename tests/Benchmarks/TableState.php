<?php

use Athphane\FilamentSupport\Actions\NotificationRecordAction;
use Athphane\FilamentSupport\Forms\Components\AvatarUpload;
use Athphane\FilamentSupport\Infolists\Components\ActivityRelationSection;
use Athphane\FilamentSupport\Tables\Columns\MultiInfoColumn;
use Athphane\FilamentSupport\Tables\Filters\RelationshipSelectFilter;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;
use Released181\Athphane\FilamentSupport\Tables\Columns\MultiInfoColumn as ReleasedColumn;

require_once __DIR__.'/../Fixtures/Selection.php';
require_once __DIR__.'/../Fixtures/MultiInfo.php';
require_once __DIR__.'/../Fixtures/SavedViews.php';
require_once __DIR__.'/../../build/benchmark/MultiInfo181.php';

class ManualSelectionStats extends Component
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return SelectedExampleTable::class;
    }

    public function ids(): array
    {
        $page = $this->getTablePageInstance();
        $page->filterIds = '1,2,3';
        $page->bootedHasSelectedRecordsFilter();

        return $page->getFilteredSortedTableQuery()->pluck('id')->all();
    }
}

it('measures selected widget rows, authorized column links and saved table state', function (): void {
    prepareSelectionTable();
    setUpSavedViews();
    $page = Livewire::test(SavedTablePage::class)->instance();
    $page->tableFilters = ['owned' => ['isActive' => true]];
    $page->tableSort = 'name:desc';
    $page->activeTab = 'recent';
    $page->tableColumnSearches = ['name' => 'alpha'];
    $page->tableSearch = 'alpha';
    $page->saveViewNamed('example');

    $measure = function (array $cases, mixed $expected, int $queries): array {
        $results = [];
        foreach ($cases as $name => $run) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            expect($run())->toBe($expected);
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();
            expect($count)->toBe($queries);
            $results[$name]['queries'] = $count;
        }

        for ($round = -3; $round < 21; $round++) {
            foreach (($round % 2 ? array_reverse($cases) : $cases) as $name => $run) {
                gc_collect_cycles();
                $start = hrtime(true);
                $result = $run();
                $elapsed = (hrtime(true) - $start) / 1e6;
                expect($result)->toBe($expected);
                if ($round >= 0) {
                    $results[$name]['samples_ms'][] = $elapsed;
                }
            }
        }

        foreach ($results as &$result) {
            $samples = $result['samples_ms'];
            sort($samples);
            $result['median_ms'] = $samples[10];
        }

        return $results;
    };

    $results = $measure([
        'overwrite' => function () use ($page) {
            $page->tableSearch = $page->tableSearch === 'alpha' ? 'beta' : 'alpha';
            $page->saveViewNamed('example');
        },
    ], null, 2);
    $page->tableSearch = 'alpha';
    $page->saveViewNamed('example');
    $results += $measure([
        'restore' => function () use ($page) {
            $page->tableSearch = '';
            $page->restore(1);

            return [$page->tableSearch, $page->activeTab, $page->tableSort, $page->tableColumnSearches['name']];
        },
    ], ['alpha', 'recent', 'name:desc', 'alpha'], 1);

    $results += $measure([
        'manual' => fn () => (new ManualSelectionStats)->ids(),
        'widget' => function () {
            $widget = new FilteredStats;
            $widget->filterIds = '1,2,3';

            return $widget->ids();
        },
    ], [1, 2], 1);

    Filament::setCurrentPanel(Panel::make()->id('staff')->resources([MultiInfoViewResource::class]));
    Route::get('clients/{record}', fn () => null)->name('clients.view');
    Route::get('clients/{record}/edit', fn () => null)->name('clients.edit');
    Route::getRoutes()->refreshNameLookups();
    $rows = $expected = [];
    foreach (range(1, 100) as $id) {
        $rows[] = (new MultiInfoRecord)
            ->setRelation('client', new MultiInfoRecord(['name' => 'Client', 'code' => $id, 'editable' => true]))
            ->setRelation('project', new MultiInfoRecord(['name' => 'Project', 'code' => $id, 'viewable' => $id % 2]));
        $expected[] = [url("/clients/{$id}/edit"), $id % 2 ? url("/clients/{$id}") : null];
    }
    $cases = [];
    foreach (['released' => ReleasedColumn::class, 'resolver' => MultiInfoColumn::class] as $name => $class) {
        $column = $class::make('client_id')->relationships('client', 'project')->viewWhenEditDenied();
        $cases[$name] = fn () => array_map(fn ($row) => array_column($column->record($row)->getRows(), 'url'), $rows);
    }
    $results += $measure($cases, $expected, 0);
    $link = TextColumn::make('website')->externalLink();
    $record = new MultiInfoRecord(['code' => 1, 'viewable' => true, 'name' => 'Example']);
    $activity = (new MultiInfoRecord)->setRelation('causer', $record);
    $operations = [
        'external' => fn () => $link->getUrl('example.org') === 'https://example.org' && (bool) $link->getIcon('example.org'),
        'notification' => function () use ($record) {
            $payload = Notification::make()->actions([NotificationRecordAction::make()->forRecord($record)])->toArray();

            return $payload['actions'][0]['url'] === url('/clients/1');
        },
        'section' => function () use ($page, $activity) {
            $section = Schema::make($page)->model($activity)->components([ActivityRelationSection::make('causer')])->getComponents()[0];
            $entry = $section->getChildComponents()[0];

            return $entry->getState() === 'Example' && $entry->getUrl() === url('/clients/1');
        },
        'avatar' => fn () => AvatarUpload::make('avatar')->getVisibility() === 'private',
        'filter' => fn () => RelationshipSelectFilter::make('client')->relationship('client', 'name')->getFormField()->isPreloaded(),
    ];
    foreach ($operations as $name => $operation) {
        $results += $measure([$name => fn () => array_map(fn () => $operation(), range(1, 100))], array_fill(0, 100, true), 0);
    }

    file_put_contents(__DIR__.'/../../build/benchmark/table-state.json', json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
});
