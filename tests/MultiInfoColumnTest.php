<?php

use Athphane\FilamentSupport\Tables\Columns\MultiInfoColumn;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Panel;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Livewire\LivewireServiceProvider;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

beforeEach(function (): void {
    app()->register(LivewireServiceProvider::class);
    app()->register(SupportServiceProvider::class);
});

it('escapes plain rows and preserves explicitly trusted markup', function (): void {
    $column = MultiInfoColumn::make('name')
        ->rowOne('<script>unsafe</script>')
        ->rowTwo(new HtmlString('<em>Safe</em>'));

    $html = $column->toHtml();
    expect($html)->toContain('&lt;script&gt;unsafe&lt;/script&gt;', '<em>Safe</em>');
    expect(str_contains($html, '<script>'))->toBeFalse();
});

it('uses column state and evaluates descriptions once instead of row two', function (): void {
    $calls = 0;
    $column = MultiInfoColumn::make('number')
        ->table(new Table(new ListRecords))
        ->record(new MultiInfoRecord(['number' => 0, 'notes' => '<b>Notes</b>']))
        ->rowTwo('unused')
        ->description(function (Model $record) use (&$calls) {
            $calls++;

            return str($record['notes']);
        })
        ->rowOneWeight(FontWeight::Bold)
        ->rowTwoWeight(fn (): string => 'medium')
        ->wrap();

    $html = $column->toHtml();
    expect($html)->toContain('0', '&lt;b&gt;Notes&lt;/b&gt;', 'fi-font-bold', 'fi-font-medium', 'fi-wrapped');
    expect(str_contains($html, 'unused'))->toBeFalse();
    expect(str_contains($html, '<b>'))->toBeFalse();
    expect($calls)->toBe(1);
});

it('retains zero text and omits blank lines', function (): void {
    $column = MultiInfoColumn::make('name')
        ->rowOne('0')
        ->rowTwo(fn (): ?string => null);

    expect(array_column($column->getRows(), 'text'))->toBe(['0']);
});

it('eager loads both relationships without replacing existing constraints', function (): void {
    $query = MultiInfoRecord::query()->with(['client' => fn ($query) => $query->where('active', true)]);
    $constraint = $query->getEagerLoads()['client'];
    $column = MultiInfoColumn::make('client_id')->relationships('client', 'project');

    expect($column->applyEagerLoading($query)->getEagerLoads())
        ->toHaveKeys(['client', 'project'])
        ->and($query->getEagerLoads()['client'])->toBe($constraint);
});

it('preserves constrained parents when adding a nested relationship', function (bool $explicit): void {
    $query = MultiInfoRecord::query()->with(['project' => fn ($query) => $query->where('active', true)]);
    $constraint = $query->getEagerLoads()['project'];
    $column = $explicit
        ? MultiInfoColumn::make('client_id')->relationships('client', 'project.client')
        : MultiInfoColumn::make('project.client.name');

    expect($column->applyEagerLoading($query)->getEagerLoads())
        ->toHaveKeys(['project', 'project.client'])
        ->and($query->getEagerLoads()['project'])->toBe($constraint);
})->with(['explicit relationships' => true, 'inferred from column name' => false]);

it('queries only the primary relationship when a description replaces the second row', function (): void {
    Schema::create('multi_info_records', function (Blueprint $table): void {
        $table->id();
        $table->integer('client_id');
        $table->integer('project_id');
    });
    MultiInfoRecord::query()->insert(['id' => 1, 'client_id' => 1, 'project_id' => 1]);
    $column = MultiInfoColumn::make('client_id')
        ->relationships('client', 'project')
        ->description(fn (): string => 'Other details');

    DB::enableQueryLog();
    try {
        $record = $column->applyEagerLoading(MultiInfoRecord::query())->firstOrFail();
        expect(DB::getQueryLog())->toHaveCount(2)
            ->and($record->relationLoaded('client'))->toBeTrue()
            ->and($record->relationLoaded('project'))->toBeFalse();
    } finally {
        DB::disableQueryLog();
    }

    $query = MultiInfoRecord::query()->with('project');
    expect($column->applyEagerLoading($query)->getEagerLoads())->toHaveKeys(['client', 'project']);
});

it('loads nested title relationships once while preserving the parent constraint', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make());
    Schema::create('multi_info_records', function (Blueprint $table): void {
        $table->id();
        $table->integer('project_id');
        $table->integer('client_id');
        $table->string('name');
    });
    foreach (range(1, 5) as $id) {
        MultiInfoRecord::query()->insert(['id' => $id, 'project_id' => $id, 'client_id' => $id, 'name' => "Client $id"]);
    }

    $query = MultiInfoRecord::query()->orderBy('id')->with(['project' => fn ($query) => $query->where('id', '<', 5)]);
    $column = MultiInfoColumn::make('project_id')
        ->relationships('project', 'client')
        ->titleAttributes('client.name', 'project.name')
        ->description('Details');

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $records = $column->applyEagerLoading($query)->get();
        $labels = $records->map(fn (Model $record): mixed => $column->record($record)->getRows()[0]['text']);
        expect($labels->all())->toBe(['Client 1', 'Client 2', 'Client 3', 'Client 4', 'Details'])
            ->and(DB::getQueryLog())->toHaveCount(3);
    } finally {
        DB::disableQueryLog();
    }
});

it('stops eager loading at JSON and accessor segments of a title', function (): void {
    $column = MultiInfoColumn::make('project_id')
        ->relationships('project', 'client')
        ->titleAttributes('client.metadata.title', 'display.name');

    $loads = $column->applyEagerLoading(MultiInfoRecord::query())->getEagerLoads();
    expect(array_keys($loads))->toEqualCanonicalizing(['project', 'project.client', 'client']);

    $column->titleAttributes('details.title', 'name');
    expect(array_keys($column->applyEagerLoading(MultiInfoRecord::query())->getEagerLoads()))
        ->toEqualCanonicalizing(['project', 'client']);
});

it('links authorized records by route key and displays restricted records as text', function (): void {
    $panel = Panel::make()->resources([MultiInfoResource::class]);
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel($panel);
    Route::get('clients/{record}/edit', fn () => null)->name('clients.edit');
    Route::getRoutes()->refreshNameLookups();

    $record = (new MultiInfoRecord)
        ->setRelation('client', new MultiInfoRecord(['name' => 'Client', 'slug' => 'acme', 'editable' => true]))
        ->setRelation('project', new MultiInfoRecord(['code' => 'Private', 'slug' => 'hidden', 'editable' => false]));

    $column = MultiInfoColumn::make('client_id')->record($record)
        ->relationships('client', 'project')->titleAttributes('name', 'code')
        ->openUrlInNewTab();

    $html = $column->toHtml();
    expect($column->isClickDisabled())->toBeTrue()
        ->and($html)->toContain('/clients/acme/edit', 'Client', 'Private', 'target="_blank"', 'rel="noopener noreferrer"')
        ->and(str($html)->between('<a ', '</a>')->toString())->toContain('fi-color-primary', '<svg', 'Client');
    expect(str_contains($html, '/clients/hidden/edit'))->toBeFalse()
        ->and(substr_count($html, 'fi-color-primary'))->toBe(1);

    $record->getRelation('project')->setAttribute('editable', true);
    expect(substr_count($column->toHtml(), 'fi-color-primary'))->toBe(2);
});

it('omits missing relationships and keeps unregistered records unlinked', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make());
    $record = (new MultiInfoRecord)
        ->setRelation('client', null)
        ->setRelation('project', new MultiInfoRecord(['name' => 'Project']));

    $column = MultiInfoColumn::make('client_id')->record($record)->relationships('client', 'project');

    $html = $column->toHtml();
    expect($html)->toContain('Project')
        ->and($column->getRows())->toHaveCount(1);
    expect(str_contains($html, 'href='))->toBeFalse();
});

it('prefers the resource key and skips missing keys', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([MultiInfoCustomKeyResource::class]));
    Route::get('clients/{record}/edit', fn () => null)->name('clients.edit');
    Route::getRoutes()->refreshNameLookups();

    $record = (new MultiInfoRecord)
        ->setRelation('client', new MultiInfoRecord(['name' => 'Client', 'slug' => 'wrong', 'code' => 'right', 'editable' => true]))
        ->setRelation('project', new MultiInfoRecord(['name' => 'Project', 'slug' => 'wrong', 'editable' => true]));

    $column = MultiInfoColumn::make('client_id')->record($record)->relationships('client', 'project');

    expect(array_column($column->getRows(), 'url'))->toBe([url('/clients/right/edit'), null]);
});

class MultiInfoRecord extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata' => 'array'];

    public function details(string $key): string
    {
        return $key;
    }

    public function getDisplayAttribute(): array
    {
        return ['name' => 'Display name'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}

class MultiInfoResource extends Resource
{
    protected static ?string $model = MultiInfoRecord::class;

    public static function getNavigationIcon(): HtmlString
    {
        return new HtmlString('<svg aria-hidden="true"></svg>');
    }

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return 'clients';
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function hasPage(string $page): bool
    {
        return $page === 'edit';
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) $record->getAttribute('editable');
    }
}

class MultiInfoCustomKeyResource extends MultiInfoResource
{
    public static function getRecordRouteKeyName(): ?string
    {
        return 'code';
    }
}

class MultiInfoViewResource extends MultiInfoCustomKeyResource
{
    public static function hasPage(string $page): bool
    {
        return in_array($page, ['view', 'edit'], true);
    }

    public static function canView(Model $record): bool
    {
        return (bool) $record->getAttribute('viewable');
    }
}

it('checks view and edit permissions independently for both relationship rows', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([MultiInfoViewResource::class]));
    Route::get('clients/{record}', fn () => null)->name('clients.view');
    Route::get('clients/{record}/edit', fn () => null)->name('clients.edit');
    Route::getRoutes()->refreshNameLookups();

    $client = new MultiInfoRecord(['name' => 'Acme', 'code' => 'acme', 'viewable' => true]);
    $project = new MultiInfoRecord(['name' => 'Office', 'code' => 'office', 'editable' => true]);
    $record = (new MultiInfoRecord)->setRelation('client', $client)->setRelation('project', $project);
    $column = MultiInfoColumn::make('client_id')->record($record)->relationships('client', 'project');
    $urls = fn (): array => array_column($column->getRows(), 'url');

    expect($urls())->toBe([null, url('/clients/office/edit')]);
    $column->viewWhenEditDenied();
    expect($urls())->toBe([url('/clients/acme'), url('/clients/office/edit')]);
    $column->relationshipPages('view', 'view');
    expect($urls())->toBe([url('/clients/acme'), null]);
    $column->relationshipPages(null, 'edit');
    expect($urls())->toBe([null, url('/clients/office/edit')]);

    $client->setAttribute('viewable', false);
    $column->relationshipPages('edit', null);
    expect($urls())->toBe([null, null]);
    expect(fn () => $column->relationshipPages('overview'))->toThrow(InvalidArgumentException::class);
});

it('leaves a missing view page unlinked even for editors', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([MultiInfoResource::class]));
    $record = (new MultiInfoRecord)->setRelation('client', new MultiInfoRecord([
        'name' => 'Client', 'slug' => 'client', 'editable' => true,
    ]))->setRelation('project', null);
    $column = MultiInfoColumn::make('client_id')->record($record)
        ->relationships('client', 'project')->relationshipPages('view', null);

    expect(array_column($column->getRows(), 'url'))->toBe([null]);
});

it('renders plain text when authorized nested pages need a missing parent parameter', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([MultiInfoViewResource::class]));
    Route::get('parents/{parent}/clients/{record}', fn () => null)->name('clients.view');
    Route::get('parents/{parent}/clients/{record}/edit', fn () => null)->name('clients.edit');
    Route::getRoutes()->refreshNameLookups();

    $record = (new MultiInfoRecord)
        ->setRelation('client', new MultiInfoRecord(['name' => 'Acme', 'code' => 'acme', 'editable' => true]))
        ->setRelation('project', new MultiInfoRecord(['name' => 'Office', 'code' => 'office', 'viewable' => true]));
    $column = MultiInfoColumn::make('client_id')->record($record)
        ->relationships('client', 'project')->viewWhenEditDenied();

    $html = $column->toHtml();
    expect($html)->toContain('Acme', 'Office')
        ->and(str_contains($html, 'href='))->toBeFalse();
});

it('does not suppress a missing route registration', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([MultiInfoResource::class]));
    $record = (new MultiInfoRecord)
        ->setRelation('client', new MultiInfoRecord(['name' => 'Acme', 'slug' => 'acme', 'editable' => true]))
        ->setRelation('project', null);
    MultiInfoColumn::make('client_id')->record($record)->relationships('client', 'project')->getRows();
})->throws(RouteNotFoundException::class);
