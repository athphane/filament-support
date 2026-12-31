<?php

use Athphane\FilamentSupport\Actions\CreateResourceAction;
use Athphane\FilamentSupport\Actions\EditResourceAction;
use Filament\Actions\Action;
use Filament\FilamentManager;
use Filament\Panel;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class ResourceActionRecord extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}

class ResourceActionExample extends Resource
{
    protected static ?string $model = ResourceActionRecord::class;

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return 'example';
    }

    public static function hasPage(string $page): bool
    {
        return in_array($page, ['create', 'edit'], true);
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) $record->getAttribute('editable');
    }
}

beforeEach(function (): void {
    app()->singleton('filament', FilamentManager::class);
    Route::get('example/create', fn () => '')->name('example.create');
    Route::get('example/{record}/edit', fn () => '')->name('example.edit');
    Route::getRoutes()->refreshNameLookups();
});

it('links to create pages with parameters and configurable new tabs', function (): void {
    $action = CreateResourceAction::make(ResourceActionExample::class)->parameters(['client_id' => 23]);

    expect($action->getName())->toBe('createResource')
        ->and($action->isVisible())->toBeTrue()
        ->and($action->getUrl())->toBe(url('/example/create?client_id=23'))
        ->and($action->shouldOpenUrlInNewTab())->toBeTrue()
        ->and($action->openUrlInNewTab(false)->shouldOpenUrlInNewTab())->toBeFalse();
});

it('uses the current record for edit links even when parameters supply a different record', function (): void {
    $action = EditResourceAction::make('editPost')->resource(ResourceActionExample::class)
        ->parameters(fn (Model $record): array => ['client_id' => $record->getKey(), 'record' => 'other']);
    $record = (new ResourceActionRecord)->forceFill(['id' => 8, 'slug' => 'post', 'editable' => true]);

    expect($action->getName())->toBe('editPost')
        ->and($action->shouldOpenUrlInNewTab())->toBeTrue()
        ->and($action->getUrl())->toBeNull()
        ->and($action->record($record)->getUrl())->toBe(url('/example/post/edit?client_id=8'))
        ->and((clone $action)->record((clone $record)->forceFill(['editable' => false]))->getUrl())->toBeNull();
});

it('prefers the custom resource key and skips records without that key', function (): void {
    $resource = new class extends ResourceActionExample
    {
        protected static ?string $recordRouteKeyName = 'uuid';
    };
    $record = (new ResourceActionRecord)->forceFill(['slug' => 'post', 'editable' => true]);
    $action = EditResourceAction::make($resource::class)->record($record);

    expect($action->isHidden())->toBeTrue();
    $record->setAttribute('uuid', 'resource-key');
    expect($action->getUrl())->toBe(url('/example/resource-key/edit'));
});

it('hides inaccessible, missing or denied pages and never exposes their URLs', function (): void {
    $restricted = new class extends ResourceActionExample
    {
        public static function canAccess(): bool
        {
            return false;
        }
    };
    $missing = new class extends ResourceActionExample
    {
        public static function hasPage(string $page): bool
        {
            return false;
        }
    };
    $denied = new class extends ResourceActionExample
    {
        public static function canCreate(): bool
        {
            return false;
        }
    };

    foreach ([$restricted, $missing, $denied] as $resource) {
        $action = CreateResourceAction::make($resource::class)->authorize(true);

        expect($action->isHidden())->toBeTrue()
            ->and($action->getAuthorizationResponse()->denied())->toBeTrue()
            ->and($action->getUrl())->toBeNull();
    }
});

it('checks the resource once per rendered row and rechecks on the next render', function (): void {
    $resource = new class extends ResourceActionExample
    {
        public static int $checks = 0;

        public static function canEdit(Model $record): bool
        {
            self::$checks++;

            return parent::canEdit($record);
        }
    };

    $record = (new ResourceActionRecord)->forceFill(['id' => 10, 'slug' => 'allowed', 'editable' => true]);
    $denied = (new ResourceActionRecord)->forceFill(['id' => 11, 'slug' => 'denied', 'editable' => false]);

    $action = EditResourceAction::make($resource::class)
        ->table(new Table(new ListRecords))
        ->label('Edit')->icon(null);

    Action::withVisibilityCache(function () use ($action, $record, $denied, $resource): void {
        expect($action->record($record)->isVisible())->toBeTrue()
            ->and($action->toHtml())->toContain('/example/allowed/edit')
            ->and($resource::$checks)->toBe(1);

        expect($action->record($denied)->isHidden())->toBeTrue()
            ->and($action->getUrl())->toBeNull()
            ->and($resource::$checks)->toBe(2);
    });

    $denied->setAttribute('editable', true);
    Action::withVisibilityCache(function () use ($action, $resource): void {
        expect($action->isVisible())->toBeTrue()
            ->and($action->toHtml())->toContain('/example/denied/edit')
            ->and($resource::$checks)->toBe(3);
    });
});
