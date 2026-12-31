<?php

use Athphane\FilamentSupport\Actions\EditResourceAction;
use Athphane\FilamentSupport\Actions\ViewOnWebsiteAction;
use Athphane\FilamentSupport\Tables\Columns\MultiInfoColumn;
use Filament\Actions\Action;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Panel;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Livewire\LivewireServiceProvider;

class BenchmarkRecord extends Model
{
    public function client(): BelongsTo
    {
        return $this->belongsTo(self::class, 'client_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(self::class, 'project_id');
    }
}

class BenchmarkResource extends Resource
{
    protected static ?string $model = BenchmarkRecord::class;

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return 'benchmark';
    }

    public static function hasPage(string $page): bool
    {
        return $page === 'edit';
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function canEdit(Model $record): bool
    {
        return ! DB::table('locks')->where('record_id', $record->getKey())->exists();
    }
}

it('benchmarks repeated table and website rendering against v1.6.0', function (): void {
    foreach (['ResourceAction', 'EditResourceAction', 'ViewOnWebsiteAction', 'MultiInfoColumn'] as $name) {
        require_once __DIR__."/../../build/benchmark/{$name}.php";
    }

    foreach ([LivewireServiceProvider::class, SupportServiceProvider::class, ActionsServiceProvider::class] as $provider) {
        app()->register($provider);
    }
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->id('benchmark'));
    config(['app.key' => str_repeat('a', 32)]);
    Route::get('benchmark/{record}/edit', fn () => '')->name('benchmark.edit');
    Route::getRoutes()->refreshNameLookups();

    Schema::create('locks', fn (Blueprint $table) => $table->integer('record_id')->primary());
    Schema::create('benchmark_records', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->integer('client_id');
        $table->integer('project_id');
    });

    foreach (range(1, 50) as $id) {
        BenchmarkRecord::query()->insert(['id' => $id, 'name' => "Row {$id}", 'client_id' => $id, 'project_id' => 51 - $id]);
    }
    $records = BenchmarkRecord::all();
    $table = new Table(new ListRecords);
    $cases = [
        'Edit links' => [EditResourceAction::class, function (string $class) use ($table, $records): string {
            $action = $class::make(BenchmarkResource::class)->table($table)->icon(null)->label('Edit')->link();
            $html = '';
            foreach ($records as $record) {
                if ($action->record($record)->isVisible()) {
                    $html .= $action->toHtml();
                }
            }

            return $html;
        }],
        'Signed previews' => [ViewOnWebsiteAction::class, function (string $class, object $counts) use ($records): string {
            $action = $class::make()->icon(null)->button()->previewUrl(function (Model $record) use ($counts): string {
                $counts->signatures++;

                return URL::temporarySignedRoute('benchmark.edit', 600, ['record' => $record]);
            }, when: function () use ($counts): bool {
                $counts->conditions++;

                return true;
            });
            $html = '';
            foreach ($records as $record) {
                $html .= $action->record($record)->toHtml();
            }

            return $html;
        }],
        'Description' => [MultiInfoColumn::class, function (string $class): string {
            $column = $class::make('client_id')->relationships('client', 'project')->description('Details');
            $html = '';
            foreach ($column->applyEagerLoading(BenchmarkRecord::query())->get() as $record) {
                $html .= $column->record($record)->toHtml();
            }

            return $html;
        }],
    ];

    $results = [];
    $measure = static fn (Closure $render, string $class, object $counts): string => Action::withVisibilityCache(fn () => $render($class, $counts));
    foreach ($cases as $name => [$class, $render]) {
        $variants = ['before' => 'Baseline\\'.$class, 'after' => $class];
        // Count SQL separately so logging overhead does not affect timed runs.
        foreach ($variants as $variant => $implementation) {
            $counts = (object) ['signatures' => 0, 'conditions' => 0];
            DB::flushQueryLog();
            DB::enableQueryLog();
            $measure($render, $implementation, $counts);
            $queries[$variant] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        for ($round = 0; $round < 24; $round++) {
            foreach ($variants as $variant => $implementation) {
                $counts = (object) ['signatures' => 0, 'conditions' => 0];
                $start = hrtime(true);
                $html = $measure($render, $implementation, $counts);
                $elapsed = (hrtime(true) - $start) / 1e6;
                expect(substr_count($html, $name === 'Description' ? 'Details' : 'href='))->toBe(50);
                expect($html)->toContain($name === 'Description' ? 'Row 50' : '/benchmark/50/edit');
                if ($round >= 4) {
                    $results[$name][$variant][] = ['ms' => $elapsed, 'sql' => $queries[$variant], ...get_object_vars($counts)];
                }
            }
            $variants = array_reverse($variants, true);
        }
    }
    file_put_contents(__DIR__.'/../../build/benchmark/results.json', json_encode($results, JSON_THROW_ON_ERROR));
});
