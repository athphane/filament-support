<?php

use Athphane\FilamentSupport\Support\StatusTabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

enum BenchmarkProjectStatus: string
{
    case Pending = 'pending';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Lost = 'lost';
}

class BenchmarkProject extends Model
{
    use SoftDeletes;
}

it('compares individual, grouped and conditional badge counts', function (): void {
    require_once __DIR__.'/../../build/benchmark/StatusTabs.php';

    Schema::create('benchmark_projects', function (Blueprint $table): void {
        $table->id();
        $table->string('status')->index();
        $table->softDeletes();
    });

    $cases = BenchmarkProjectStatus::cases();
    foreach (array_chunk(range(0, 4999), 250) as $batch) {
        BenchmarkProject::query()->insert(array_map(fn (int $index): array => [
            'status' => $cases[$index % 5]->value,
            'deleted_at' => $index % 13 === 0 ? '2026-01-01' : null,
        ], $batch));
    }

    $variants = [
        'individual' => function () use ($cases): array {
            $tabs = ['all' => Tab::make('All')];
            foreach ($cases as $case) {
                $tabs[$case->value] = Tab::make($case->name)
                    ->badge(fn (): int => BenchmarkProject::query()->where('status', $case)->count());
            }

            return $tabs;
        },
        'grouped' => fn (): array => Baseline\Athphane\FilamentSupport\Support\StatusTabs::for(BenchmarkProjectStatus::class)
            ->countsUsing(fn () => BenchmarkProject::query())->get(),
        'conditional' => fn (): array => StatusTabs::for(BenchmarkProjectStatus::class)
            ->countsUsing(fn () => BenchmarkProject::query())->get(),
    ];

    $samples = [];
    $expected = null;
    for ($round = 0; $round < 45; $round++) {
        foreach ($variants as $name => $build) {
            $tabs = $build();
            if ($round === 0) {
                DB::flushQueryLog();
                DB::enableQueryLog();
            }

            $start = hrtime(true);
            $values = array_map(fn (Tab $tab) => $tab->getBadge(), $tabs);
            $elapsed = (hrtime(true) - $start) / 1e6;

            if ($round === 0) {
                DB::disableQueryLog();
                expect(DB::getQueryLog())->toHaveCount($name === 'individual' ? 5 : 1);
            }

            $expected ??= $values;
            expect($values)->toBe($expected);
            if ($round >= 5) {
                $samples[$name][] = $elapsed;
            }
        }
        $first = array_key_first($variants);
        $variants[$first] = array_shift($variants);
    }

    file_put_contents(__DIR__.'/../../build/status-tabs.json', json_encode($samples, JSON_THROW_ON_ERROR));
});
