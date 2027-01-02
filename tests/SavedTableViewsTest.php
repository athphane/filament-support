<?php

use Athphane\FilamentSupport\FilamentSupportServiceProvider;
use Athphane\FilamentSupport\Support\SavedViews\SavedView;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

require_once __DIR__.'/Fixtures/SavedViews.php';

beforeEach(function (): void {
    setUpSavedViews();
});

it('saves, replaces, applies and deletes views through Filament actions', function (): void {
    Livewire::test(SavedTablePage::class)
        ->callTableAction('saveView', data: ['name' => 'Mine'])
        ->set('activeTab', 'recent')
        ->set('tableFilters', ['owned' => ['isActive' => true]])
        ->set('tableSearch', 'blue')
        ->set('tableColumnSearches', ['name' => 'Sam'])
        ->set('tableSort', 'name:desc')
        ->set('tableRecordsPerPage', 25)
        ->callTableAction('saveView', data: ['name' => 'Mine']);

    $id = SavedView::sole()->getKey();
    $page = Livewire::test(SavedTablePage::class)
        ->set('filterIds', '1,2')
        ->set('tableSearch', '')
        ->set('tableColumnSearches', [])
        ->set('tableSort', null)
        ->call('gotoPage', 3)
        ->callTableAction('applyView', data: ['view' => $id])
        ->assertSet('activeTab', 'recent')
        ->assertSet('tableSearch', 'blue')
        ->assertSet('tableColumnSearches', ['name' => 'Sam'])
        ->assertSet('tableSort', 'name:desc')
        ->assertSet('tableRecordsPerPage', 25)
        ->assertSet('tableDeferredFilters.owned.isActive', true)
        ->assertSet('filterIds', '')
        ->assertSet('paginators.page', 1)
        ->assertDispatched('deselectAllTableRecords');
    expect(session($page->instance()->getTableSearchSessionKey()))->toBe('blue')
        ->and(session($page->instance()->getTableSortSessionKey()))->toBe('name:desc')
        ->and(session($page->instance()->getTableColumnSearchesSessionKey()))->toBe(['name' => 'Sam']);
    $page->callTableAction('deleteView', data: ['view' => $id]);
    expect(SavedView::count())->toBe(0);
});

it('reads existing skeleton rows and discards unavailable or malformed values', function (string $sort): void {
    Schema::rename('filament_saved_views', 'saved_views');
    config(['filament-support.saved_views.model' => LegacyView::class, 'filament-support.saved_views.legacy_panel' => 'staff']);
    $view = LegacyView::create([
        'user_id' => 1, 'resource' => SavedTablePage::class, 'name' => 'Old',
        'state' => [
            'filters' => ['admin' => ['isActive' => true], 'removed' => [], 'owned' => 'bad'],
            'sort' => $sort, 'search' => 'old', 'perPage' => 'all',
        ],
    ]);
    Livewire::test(SavedTablePage::class)
        ->set('tableColumnSearches', ['name' => 'stale'])
        ->set('activeTab', 'recent')
        ->call('restore', $view->getKey())
        ->assertSet('tableFilters', [])
        ->assertSet('tableSort', null)
        ->assertSet('tableSearch', 'old')
        ->assertSet('activeTab', 'all')
        ->assertSet('tableColumnSearches', [])
        ->assertSet('tableRecordsPerPage', 10);
})->with(['name:wrong', 'resource:asc', 'user_id:desc', 'removed:desc']);

it('limits access by resource, user, panel guard and tenant and checks resource authorization again', function (): void {
    Livewire::test(SavedTablePage::class)->callTableAction('saveView', data: ['name' => 'Private']);
    $id = SavedView::sole()->getKey();
    $page = new SavedTablePage;
    expect(fn () => (new OtherSavedPage)->restore($id))->toThrow(ModelNotFoundException::class);
    Filament::setTenant((new User)->forceFill(['id' => 2]), true);
    expect(fn () => $page->removeView($id))->toThrow(ModelNotFoundException::class);
    Filament::setTenant(null);
    Filament::setCurrentPanel(Panel::make()->id('other'));
    expect(fn () => $page->restore($id))->toThrow(ModelNotFoundException::class);
    config(['auth.guards.admin' => config('auth.guards.web')]);
    Filament::setCurrentPanel(Panel::make()->id('staff')->authGuard('admin'));
    expect(fn () => $page->restore($id))->toThrow(HttpException::class);
    auth()->guard('admin')->setUser((new User)->forceFill(['id' => 1]));
    expect(fn () => $page->restore($id))->toThrow(ModelNotFoundException::class);
    Filament::setCurrentPanel(Panel::make()->id('staff'));
    auth()->guard('web')->setUser((new User)->forceFill(['id' => 2]));
    expect(fn () => $page->removeView($id))->toThrow(ModelNotFoundException::class);
    SavedTablePage::$allowed = false;
    expect(fn () => $page->removeView($id))->toThrow(HttpException::class)
        ->and(SavedView::count())->toBe(1);
});

it('drops removed tabs, hidden searches and malformed filter values when restoring a stale view', function (): void {
    $page = Livewire::test(SavedTablePage::class);
    $page->callTableAction('saveView', data: ['name' => 'Outdated']);
    $view = SavedView::sole();
    $view->update(['state' => [
        'activeTab' => 'deleted',
        'columnSearches' => ['resource' => 'secret', 'name' => 'valid', 'user_id' => 'unknown', 'deleted' => 'stale'],
        'search' => ['invalid'],
        'filters' => ['owned' => ['isActive' => true], 'admin' => ['isActive' => true], 'deleted' => []],
        'sort' => ['name:asc'],
        'perPage' => '25',
    ]]);
    $page->call('restore', $view->getKey())
        ->assertSet('activeTab', 'all')
        ->assertSet('tableSort', null)
        ->assertSet('tableSearch', '')
        ->assertSet('tableFilters', ['owned' => ['isActive' => true]])
        ->assertSet('tableColumnSearches', ['name' => 'valid'])
        ->assertSet('tableRecordsPerPage', 25);
});

it('publishes the optional saved view migration under the package tag', function (): void {
    $paths = ServiceProvider::pathsToPublish(
        FilamentSupportServiceProvider::class,
        'filament-support-migrations',
    );

    expect($paths)->toHaveCount(1)
        ->and(realpath(array_key_first($paths)))->toBe(realpath(__DIR__.'/../database/migrations/create_filament_saved_views_table.php.stub'))
        ->and(reset($paths))->toEndWith('_create_filament_saved_views_table.php');
});
