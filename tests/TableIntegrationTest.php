<?php

use Athphane\FilamentSupport\Tables\Concerns\HasSelectedRecordsFilter;
use Athphane\FilamentSupport\Tables\Filters\DateRangeFilter;
use Filament\Actions\ActionsServiceProvider;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\FilamentManager;
use Filament\Forms\FormsServiceProvider;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\TablesServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;

class FilterExample extends Model {}

class ExampleTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    public function table(Table $table): Table
    {
        return $table->query(FilterExample::query()->where('visible', true))
            ->filters([DateRangeFilter::make('created_at')]);
    }

    public function render(): string
    {
        return '<div>{{ $this->getFilteredTableQuery()->pluck("id")->implode(",") }}</div>';
    }
}

class SelectedExampleTable extends ExampleTable
{
    use HasSelectedRecordsFilter;
}

it('combines URL selection with dates and keeps the original scope after clearing or selecting', function (): void {
    foreach ([LivewireServiceProvider::class, SupportServiceProvider::class, SchemasServiceProvider::class, FormsServiceProvider::class, ActionsServiceProvider::class, TablesServiceProvider::class] as $provider) {
        app()->register($provider);
    }

    config(['app.cipher' => 'AES-256-CBC', 'app.key' => random_bytes(32)]);
    app()->singleton('filament', FilamentManager::class);
    Schema::create('filter_examples', function (Blueprint $table): void {
        $table->id();
        $table->boolean('visible');
        $table->timestamp('created_at');
    });

    FilterExample::insert([
        ['visible' => true, 'created_at' => '2026-01-01'],
        ['visible' => true, 'created_at' => '2026-01-02'],
        ['visible' => false, 'created_at' => '2026-01-03'],
        ['visible' => true, 'created_at' => '2026-01-04'],
    ]);

    Livewire::withQueryParams(['filter_ids' => '1,2,3', 'filters' => ['created_at' => ['date_from' => '2026-01-02']]])
        ->test(SelectedExampleTable::class)
        ->assertSeeHtml('>2</div>')
        ->callTableAction('clear-filter-ids')
        ->assertSeeHtml('>2,4</div>')
        ->callTableBulkAction('filter', [4])
        ->assertSeeHtml('>4</div>');
});
