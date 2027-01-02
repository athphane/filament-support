<?php

use Athphane\FilamentSupport\Actions\NotificationRecordAction;
use Athphane\FilamentSupport\Support\ResourceUrlResolver;
use Athphane\FilamentSupport\Traits\FilamentAdminUrls;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\Resource;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Filament::swap(new FilamentManager);
    Filament::setCurrentPanel(Panel::make()->resources([LinkedResource::class]));
    Route::get('linked/{record}', fn () => null)->name('linked.view');
    Route::get('linked/{record}/edit', fn () => null)->name('linked.edit');
    Route::getRoutes()->refreshNameLookups();
});

it('evaluates each page independently and rechecks policies and panel on reuse', function (): void {
    $record = new LinkedRecord(['id' => 42, 'editable' => true]);
    $resolver = ResourceUrlResolver::for($record)->view();
    expect($resolver->resolve())->toBeNull()
        ->and($record->getAuthorizedAdminUrl())->toBeNull()
        ->and($record->getAuthorizedAdminUrl('edit'))->toBe(url('/linked/42/edit'))
        ->and($record->getAuthorizedAdminUrl('custom'))->toBeNull()
        ->and($record->getAdminUrl('custom'))->toBe(url('/linked/42/edit'))
        ->and($record->getAdminUrl('view'))->toBe(url('/linked/42'))
        ->and($resolver->fallbackToEdit()->resolve())->toBe(url('/linked/42/edit'));

    $record->setAttribute('viewable', true);
    $record->setAttribute('editable', false);
    expect($resolver->resolve())->toBe(url('/linked/42'))
        ->and($resolver->edit()->fallbackToView()->resolve())->toBe(url('/linked/42'));

    Filament::setCurrentPanel(Panel::make());
    expect($resolver->resolve())->toBeNull();
    Filament::setCurrentPanel(null);
    expect($resolver->resolve())->toBeNull();
});

it('rejects unavailable resources, wrong models, missing keys and unsupported pages', function (): void {
    $record = new LinkedRecord(['id' => 0, 'viewable' => true]);
    expect(ResourceUrlResolver::for(null)->resolve())->toBeNull()
        ->and(ResourceUrlResolver::for(new LinkedRecord(['viewable' => true]))->resolve())->toBeNull()
        ->and(ResourceUrlResolver::for(new class extends Model {})->resource(LinkedResource::class)->resolve())->toBeNull()
        ->and(ResourceUrlResolver::for($record)->resource(BlockedResource::class)->resolve())->toBeNull()
        ->and(ResourceUrlResolver::for($record)->parameters(['record' => 3, 'extra' => 7])->resolve())->toBe(url('/linked/0?extra=7'))
        ->and(fn () => ResourceUrlResolver::for($record)->page('delete'))->toThrow(InvalidArgumentException::class);
});

it('serializes only authorized notification actions and restores native Filament buttons', function (): void {
    $record = new LinkedRecord(['id' => 5, 'editable' => true]);
    $action = NotificationRecordAction::make('open')->forRecord($record, 'edit')->label('Open')->markAsRead();
    $notification = Notification::make()->actions([$action, NotificationRecordAction::make()->forRecord($record)]);
    $payload = json_decode(json_encode($notification->toArray(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    expect($payload['actions'])->toHaveCount(1);
    $restored = Notification::fromArray($payload)->getActions()[0];
    expect($restored->getUrl())->toBe(url('/linked/5/edit'))
        ->and($restored->getLabel())->toBe('Open')
        ->and($restored->getView())->toBe(Action::BUTTON_VIEW)
        ->and($restored->getIcon())->toBe('heroicon-o-arrow-top-right-on-square')
        ->and($restored->shouldMarkAsRead())->toBeTrue()
        ->and($restored->shouldClose())->toBeTrue()
        ->and($restored->shouldOpenUrlInNewTab())->toBeTrue();
    $record->setAttribute('editable', false);
    expect($notification->toArray()['actions'])->toBe([]);
});

it('supports configured record links, explicit URLs and presentation overrides', function (): void {
    $record = new LinkedRecord(['id' => 8, 'editable' => true]);
    $action = NotificationRecordAction::make()->forRecord(ResourceUrlResolver::for($record)->fallbackToEdit());
    expect($action->getUrl())->toBe(url('/linked/8/edit'))
        ->and($action->shouldMarkAsRead())->toBeFalse();

    $action->url(fn () => '/custom')->link()->close(false)->icon('custom')->iconPosition(IconPosition::Before)->openUrlInNewTab(false);
    expect($action->getUrl())->toBe('/custom')
        ->and($action->getView())->toBe(Action::LINK_VIEW)
        ->and($action->shouldClose())->toBeFalse()
        ->and($action->getIcon())->toBe('custom')
        ->and($action->getIconPosition())->toBe(IconPosition::Before)
        ->and($action->shouldOpenUrlInNewTab())->toBeFalse()
        ->and($action->authorize(false)->getUrl())->toBeNull();
});

it('omits unusable explicit notification URLs', function (?string $url): void {
    $action = NotificationRecordAction::make()->url($url);
    expect(Notification::make()->actions([$action])->toArray()['actions'])->toBe([]);
})->with([null, '', 'javascript:alert(1)', '//example.org', '/\\example.org']);

class LinkedRecord extends Model
{
    use FilamentAdminUrls;

    protected $guarded = [];
}

class LinkedResource extends Resource
{
    protected static ?string $model = LinkedRecord::class;

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return 'linked';
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return ['view' => ViewRecord::route('/{record}'), 'edit' => EditRecord::route('/{record}/edit')];
    }

    public static function canView(Model $record): bool
    {
        return (bool) $record->getAttribute('viewable');
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) $record->getAttribute('editable');
    }
}

class BlockedResource extends LinkedResource
{
    public static function canAccess(): bool
    {
        return false;
    }
}
