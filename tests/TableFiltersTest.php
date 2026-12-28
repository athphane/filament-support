<?php

use Athphane\FilamentSupport\Tables\Concerns\HasSelectedRecordsFilter;
use Athphane\FilamentSupport\Tables\Filters\DateRangeFilter;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TableFilterRecord extends Model
{
    protected $primaryKey = 'record_number';
}

class TableFilterUuidRecord extends Model
{
    use HasUuids;

    protected $table = 'table_filter_records';

    protected $primaryKey = 'public_id';
}

class TableFilterPage extends ListRecords
{
    use HasSelectedRecordsFilter {
        applySelectedRecordsFilter as public applySelection;
    }

    protected function getSelectedRecordsFilterLimit(): int
    {
        return 2;
    }
}

beforeEach(function (): void {
    Schema::create('table_filter_records', function (Blueprint $table): void {
        $table->id('record_number');
        $table->uuid('public_id');
        $table->boolean('visible');
        $table->timestamp('created_at');
    });

    foreach (['2026-01-01 23:59:59', '2026-01-02 00:00:00', '2026-01-02 23:59:59', '2026-01-03 00:00:00', '2026-01-02 12:00:00'] as $index => $date) {
        TableFilterRecord::query()->insert([
            'created_at' => $date,
            'public_id' => 'e8595f33-1c88-4a4b-a802-62100640782'.$index,
            'visible' => $index !== 4,
        ]);
    }
});

it('applies inclusive date bounds to the scoped query', function (?string $from, ?string $until, array $expected): void {
    $query = TableFilterRecord::query()->where('visible', true);
    $filter = DateRangeFilter::make('date_filter')->dateColumns(['created_at' => 'Created']);

    $filter->apply($query, ['date_filter' => 'created_at', 'date_from' => $from, 'date_until' => $until]);

    expect($query->orderBy('record_number')->pluck('record_number')->all())->toBe($expected);
})->with([
    ['2026-01-02', '2026-01-02', [2, 3]],
    ['2026-01-02 00:00:00', null, [2, 3, 4]],
    [null, '2026-01-02', [1, 2, 3]],
    [null, null, [1, 2, 3, 4]],
]);

it('ignores missing or unlisted column names in date filter state', function (mixed $column): void {
    $filter = DateRangeFilter::make('date_filter')->dateColumns(['created_at' => 'Created']);
    $query = TableFilterRecord::query()->where('visible', true);

    $filter->apply($query, ['date_filter' => $column, 'date_from' => '2026-01-03']);

    expect($query->count())->toBe(4);
})->with([[null], ['private_date'], [['created_at']]]);

it('keeps a single date column fixed and ignores malformed dates', function (): void {
    $filter = DateRangeFilter::make('created_at');
    $query = TableFilterRecord::query();

    $filter->apply($query, ['date_filter' => 'other', 'date_from' => '2026-01-03', 'date_until' => '2026-02-30']);

    expect($query->pluck('record_number')->all())->toBe([4])
        ->and($filter->getFormSchema())->toHaveCount(2)
        ->and($filter->dateColumns(['created_at' => 'Created'])->getFormSchema())->toHaveCount(3);
});

it('exposes removable indicators for each active date bound', function (): void {
    $filter = new class('date_filter') extends DateRangeFilter
    {
        public function getState(): array
        {
            return ['date_filter' => 'created_at', 'date_from' => '2026-01-01', 'date_until' => '2026-01-02'];
        }
    };
    $filter->configure();
    $indicators = $filter->dateColumns(['created_at' => 'Created'])->getIndicators();

    expect($indicators['date_from']->getRemoveField())->toBe('date_from')
        ->and($indicators['date_until']->getRemoveField())->toBe('date_until')
        ->and($indicators['date_from']->getLabel())->toContain('Created');
});

it('filters custom primary keys without widening record visibility', function (mixed $ids, array $expected): void {
    $page = new TableFilterPage;
    $page->filterIds = $ids;
    $query = TableFilterRecord::query()->where('visible', true);

    $page->applySelection($query);

    expect($query->orderBy('record_number')->pluck('record_number')->all())->toBe($expected);
})->with([
    'empty' => ['', [1, 2, 3, 4]],
    'single' => [3, [3]],
    'scoped' => ['2,5', [2]],
    'malformed' => ['1,2x', []],
    'empty key' => ['1,', []],
    'overflow' => ['1,99999999999999999999999', []],
    'array' => [['1', '2'], []],
    'over limit' => ['1,2,3', []],
]);

it('filters UUID primary keys and rejects malformed UUIDs', function (): void {
    $page = new TableFilterPage;
    $page->filterIds = 'e8595f33-1c88-4a4b-a802-621006407821';

    expect($page->applySelection(TableFilterUuidRecord::query())->pluck('record_number')->all())->toBe([2]);

    $page->filterIds .= ',invalid';

    expect($page->applySelection(TableFilterUuidRecord::query())->count())->toBe(0);
});
