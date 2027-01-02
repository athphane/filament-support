<?php

use Athphane\FilamentSupport\Support\SavedViews\SavedView;
use Athphane\FilamentSupport\Tables\Concerns\HasSavedTableViews;
use Athphane\FilamentSupport\Tables\Concerns\HasSelectedRecordsFilter;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use BladeUI\Icons\IconsManifest;
use Filament\Actions\ActionsServiceProvider;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Forms\FormsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Panel;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Tables\TablesServiceProvider;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\User;
use Livewire\Component;
use Livewire\LivewireServiceProvider;

class LegacyView extends SavedView
{
    protected $table = 'saved_views';
}

class SavedTableBase extends Component implements HasActions, HasSchemas, HasTable
{
    use HasSavedTableViews;
    use HasTabs;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public static bool $allowed = true;

    public static function getResource(): string
    {
        return static::class;
    }

    public static function canAccess(): bool
    {
        return self::$allowed;
    }

    public function getTabs(): array
    {
        return ['all' => Tab::make(), 'recent' => Tab::make()];
    }

    public function table(Table $table): Table
    {
        return $table->query(SavedView::query())
            ->columns([
                TextColumn::make('name')->searchable(isIndividual: true)->sortable(),
                TextColumn::make('resource')->searchable(isIndividual: true)->sortable()->hidden(),
                TextColumn::make('user_id'),
            ])
            ->persistSearchInSession()->persistColumnSearchesInSession()->persistSortInSession()
            ->filters([Filter::make('owned'), Filter::make('admin')->hidden()])
            ->paginated([10, 25])
            ->headerActions([$this->savedViewsAction()]);
    }

    public function render(): string
    {
        return '<div></div>';
    }

    public function restore(int $id): void
    {
        $this->applyTableView($id);
    }

    public function removeView(int $id): void
    {
        $this->deleteTableView($id);
    }
}

class SavedTablePage extends SavedTableBase
{
    use HasSelectedRecordsFilter;

    public function saveViewNamed(string $name): void
    {
        $this->saveTableView($name);
    }
}

class OtherSavedPage extends SavedTablePage {}

function setUpSavedViews(): void
{
    app()->instance(IconsManifest::class, new IconsManifest(new Filesystem, base_path('bootstrap/cache/icons.php'), app(Factory::class)));
    foreach ([LivewireServiceProvider::class, BladeIconsServiceProvider::class, BladeHeroiconsServiceProvider::class, SupportServiceProvider::class, SchemasServiceProvider::class, FormsServiceProvider::class, ActionsServiceProvider::class, TablesServiceProvider::class, NotificationsServiceProvider::class] as $provider) {
        app()->register($provider);
    }
    config(['app.cipher' => 'AES-256-CBC', 'app.key' => random_bytes(32)]);
    app()->singleton('filament', FilamentManager::class);
    Filament::setCurrentPanel(Panel::make()->id('staff'));
    auth()->guard('web')->setUser((new User)->forceFill(['id' => 1]));
    SavedTablePage::$allowed = true;
    (require __DIR__.'/../../database/migrations/create_filament_saved_views_table.php.stub')->up();
}
