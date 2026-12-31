<?php

use Athphane\FilamentSupport\Enums\PublishStatuses;
use Athphane\FilamentSupport\Support\StatusTabs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StatusTabRecord extends Model
{
    use SoftDeletes;
}

enum StatusTabPriority: int
{
    case LowPriority = 0;
    case HighPriority = 1;
}

enum StatusTabReserved: string
{
    case Everything = 'all';
}

beforeEach(function (): void {
    Schema::create('status_tab_records', function (Blueprint $table): void {
        $table->id();
        $table->string('status');
        $table->integer('priority');
        $table->integer('team_id');
        $table->timestamps();
        $table->softDeletes();
    });

    StatusTabRecord::query()->insert([
        ['status' => 'draft', 'priority' => 0, 'team_id' => 1, 'deleted_at' => null],
        ['status' => 'draft', 'priority' => 1, 'team_id' => 1, 'deleted_at' => null],
        ['status' => 'draft', 'priority' => 1, 'team_id' => 2, 'deleted_at' => null],
        ['status' => 'pending', 'priority' => 1, 'team_id' => 1, 'deleted_at' => null],
        ['status' => 'pending', 'priority' => 1, 'team_id' => 1, 'deleted_at' => now()],
    ]);
});

it('builds native tabs with enum metadata and no badges by default', function (): void {
    $tabs = StatusTabs::for(PublishStatuses::class)->get();

    expect(array_keys($tabs))->toBe(['all', 'draft', 'pending', 'published', 'rejected'])
        ->and($tabs['pending']->getLabel())->toBe('Pending Review')
        ->and($tabs['pending']->getIcon())->toBe(PublishStatuses::PENDING->getIcon())
        ->and($tabs['pending']->getBadgeColor())->toBeNull()
        ->and($tabs['pending']->hasBadge())->toBeFalse()
        ->and($tabs['all']->modifyQuery(StatusTabRecord::query())->count())->toBe(4)
        ->and($tabs['draft']->modifyQuery(StatusTabRecord::query()->where('team_id', 1))->count())->toBe(2);
});

it('shares a single scoped count query lazily per set without changing the source builder', function (): void {
    $source = StatusTabRecord::query()->where('team_id', 1)->orderBy('id')->select('id');
    $original = $source->toSql();
    $builder = StatusTabs::for(PublishStatuses::class)->countsUsing(fn () => $source)->badgeColors();

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $tabs = $builder->get();
        expect($tabs['all']->getBadge())->toBeNull()
            ->and(DB::getQueryLog())->toBeEmpty()
            ->and($tabs['pending']->getBadge())->toBe('1')
            ->and($tabs['draft']->getBadge())->toBe('2')
            ->and($tabs['published']->getBadge())->toBe('0')
            ->and($tabs['pending']->getBadge())->toBe('1')
            ->and($tabs['pending']->getBadgeColor())->toBe('info')
            ->and(DB::getQueryLog())->toHaveCount(1)
            ->and($source->toSql())->toBe($original);
    } finally {
        DB::disableQueryLog();
    }

    StatusTabRecord::query()->where('status', 'pending')->delete();
    expect($builder->get()['pending']->getBadge())->toBe('0');
});

it('preserves zero keys and qualified columns when selecting cases', function (): void {
    $tabs = StatusTabs::for(StatusTabPriority::class)
        ->column('status_tab_records.priority')
        ->countsUsing(fn () => StatusTabRecord::query())
        ->withAll(false)
        ->get();

    expect(array_keys($tabs))->toBe([0, 1])
        ->and($tabs[0]->getLabel())->toBe('Low Priority')
        ->and($tabs[0]->getBadge())->toBe('1')
        ->and($tabs[0]->modifyQuery(StatusTabRecord::query())->count())->toBe(1);

    $filtered = StatusTabs::for(PublishStatuses::class)
        ->only([PublishStatuses::PUBLISHED, PublishStatuses::PENDING, PublishStatuses::REJECTED])
        ->except([PublishStatuses::REJECTED])
        ->get();

    expect(array_keys($filtered))->toBe(['all', 'pending', 'published']);
});

it('does not silently replace the all tab', function (): void {
    $tabs = StatusTabs::for(StatusTabReserved::class);

    expect(fn () => $tabs->get())->toThrow(InvalidArgumentException::class)
        ->and($tabs->withAll(false)->get()['all']->getLabel())->toBe('Everything');
});

it('matches badge counts to database comparisons even for differently cased values', function (): void {
    Schema::table('status_tab_records', function (Blueprint $table): void {
        $table->string('state')->collation('NOCASE')->nullable();
    });
    StatusTabRecord::query()->where('status', 'pending')->update(['state' => 'PENDING']);
    $tabs = StatusTabs::for(PublishStatuses::class)
        ->column('state')
        ->only([PublishStatuses::PENDING, PublishStatuses::DRAFT])
        ->countsUsing(fn () => StatusTabRecord::query()->where('team_id', 1))
        ->get();

    $matching = $tabs['pending']->modifyQuery(StatusTabRecord::query()->where('team_id', 1))->count();
    expect($matching)->toBe(1)
        ->and($tabs['pending']->getBadge())->toBe((string) $matching)
        ->and($tabs['draft']->getBadge())->toBe('0');
});
