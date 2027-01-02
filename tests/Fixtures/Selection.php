<?php

use Athphane\FilamentSupport\Tables\Concerns\ExposesFilteredTableToWidgets;
use Athphane\FilamentSupport\Tables\Concerns\HasSelectedRecordsFilter;
use Athphane\FilamentSupport\Tables\Filters\DateRangeFilter;
use Athphane\FilamentSupport\Widgets\Concerns\InteractsWithFilteredPageTable;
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
    use ExposesFilteredTableToWidgets;
    use HasSelectedRecordsFilter;

    public ?string $activeTab = null;

    public ?Model $parentRecord = null;
}

class FilteredStats extends Component
{
    use InteractsWithFilteredPageTable;

    protected function getTablePage(): string
    {
        return SelectedExampleTable::class;
    }

    public function ids(): array
    {
        return $this->getPageTableQuery()->pluck('id')->all();
    }

    public function tablePage(): HasTable
    {
        return $this->getTablePageInstance();
    }
}

function prepareSelectionTable(): void
{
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
}
