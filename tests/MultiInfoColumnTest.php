<?php

use Athphane\FilamentSupport\Tables\Columns\MultiInfoColumn;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Panel;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;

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
        ->and($html)->toContain('/clients/acme/edit', 'Client', 'Private', 'target="_blank"');
    expect(str_contains($html, '/clients/hidden/edit'))->toBeFalse();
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

    public function client(): BelongsTo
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
