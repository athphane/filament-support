<?php

use Athphane\FilamentSupport\Infolists\Components\ActivityRelationSection;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Infolists\Components\TextEntry;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\LivewireServiceProvider;
use PHPUnit\Framework\Assert;

function activitySectionFor(User $activity, ActivityRelationSection $section): ActivityRelationSection
{
    app()->register(LivewireServiceProvider::class);

    $result = Schema::make(new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;
    })->model($activity)->components([$section])->getComponents()[0];
    Assert::assertInstanceOf(ActivityRelationSection::class, $result);

    return $result;
}

it('shows relation details without requiring an activity package or a configured panel', function (): void {
    Filament::swap(new FilamentManager);
    $activity = (new User)->forceFill(['causer_type' => User::class, 'causer_id' => 7])
        ->setRelation('causer', (new User)->forceFill(['name' => 'Amina']));
    $section = activitySectionFor($activity, ActivityRelationSection::make('causer')->label('Performed by')->icon(Heroicon::User));
    [$name, $type, $id] = $section->getChildComponents();

    expect($section->getHeading())->toBe('Performed by')
        ->and($section->getIcon())->toBe(Heroicon::User)
        ->and($name->getState())->toBe('Amina')
        ->and($name->getUrl())->toBeNull()
        ->and($name->getIcon('Amina'))->toBeNull()
        ->and($type->getState())->toBe(User::class)
        ->and($id->getState())->toBe(7)
        ->and($section->getHeaderActions())->toBeEmpty();
});

it('lets applications supply labels and log links from the related model and activity', function (): void {
    $activity = (new User)->forceFill(['subject_id' => 9])->setRelation('subject', (new User)->forceFill(['name' => 'Ali']));
    $section = activitySectionFor($activity, ActivityRelationSection::make('subject')
        ->recordLabelUsing(fn ($record) => strtoupper($record->getAttribute('name')))
        ->logsUrlUsing(fn ($record, $activity) => '/logs/'.$record->getAttribute('name').'/'.$activity->getAttribute('subject_id')));

    expect($section->getHeading())->toBe('Subject')
        ->and($section->getChildComponents()[0]->getState())->toBe('ALI')
        ->and($section->getHeaderActions()[0]->getUrl())->toBe('/logs/Ali/9');

    $section->logsUrlUsing(fn () => 'javascript:alert(1)');
    expect($section->getHeaderActions())->toBeEmpty();
    $section->logsUrlUsing(fn () => null);
    expect($section->getHeaderActions())->toBeEmpty();
});

it('keeps stored metadata for missing relations and skips model callbacks', function (): void {
    $activity = (new User)->forceFill(['subject_type' => 'post', 'subject_id' => 5])->setRelation('subject', null);
    $section = activitySectionFor($activity, ActivityRelationSection::make('subject')
        ->recordLabelUsing(fn () => throw new LogicException)
        ->logsUrlUsing(fn () => throw new LogicException));
    [$name, $type, $id] = $section->getChildComponents();

    Assert::assertInstanceOf(TextEntry::class, $name);
    expect($name->getState())->toBeNull()
        ->and($name->getPlaceholder())->toBe('N/A')
        ->and($name->getUrl())->toBeNull()
        ->and($type->getState())->toBe('post')
        ->and($id->getState())->toBe(5)
        ->and($section->getHeaderActions())->toBeEmpty();
});

it('shows a view link only while the current resource permits access', function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([ActivityUserResource::class]));
    Route::get('users/{record}', fn () => null)->name('users.view');
    Route::getRoutes()->refreshNameLookups();

    $user = (new User)->forceFill(['id' => 1, 'logging_name' => 'Amina', 'viewable' => true]);
    $activity = (new User)->setRelation('causer', $user);
    $section = activitySectionFor($activity, ActivityRelationSection::make('causer'));
    $name = $section->getChildComponents()[0];
    Assert::assertInstanceOf(TextEntry::class, $name);

    expect($name->getState())->toBe('Amina')
        ->and($name->getUrl())->toBe(url('users/1'))
        ->and($name->getIcon('Amina'))->toBe(Heroicon::OutlinedLink)
        ->and($name->shouldOpenUrlInNewTab())->toBeTrue();

    $user->setAttribute('viewable', false);
    expect($name->getUrl())->toBeNull()->and($name->getIcon('Amina'))->toBeNull();
});

class ActivityUserResource extends Resource
{
    protected static ?string $model = User::class;

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return 'users';
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function hasPage(string $page): bool
    {
        return $page === 'view';
    }

    public static function canView(Model $record): bool
    {
        return (bool) $record->getAttribute('viewable');
    }
}
