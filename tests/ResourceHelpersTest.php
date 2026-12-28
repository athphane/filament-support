<?php

use Athphane\FilamentSupport\FilamentSupportServiceProvider;
use Athphane\FilamentSupport\Modifiers\FilamentTables;
use Athphane\FilamentSupport\Support\GlobalSearchShortcuts;
use Athphane\FilamentSupport\Traits\HasFilteredResourceUrls;
use Filament\Panel;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\Url;
use Livewire\LivewireServiceProvider;

it('hydrates the Filament list page filter state from a resource URL', function (): void {
    app()->register(LivewireServiceProvider::class);
    $resource = new class
    {
        use HasFilteredResourceUrls;

        public static function getUrl(string $page, array $parameters): string
        {
            return url()->query('/posts/'.$page, $parameters);
        }
    };

    $url = $resource::getUrlWithFilters([
        'category' => 3,
        'archived' => false,
        'attention' => ['isActive' => true],
        'tags' => ['values' => [4, 8]],
        'correlation' => ['id' => 'a+b & c'],
    ]);

    expect(parse_url($url, PHP_URL_PATH))->toBe('/posts/index');
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    request()->query->replace($query);
    $list = new ListRecords;
    $list->getAttributes()->first(
        static fn ($attribute): bool => $attribute instanceof Url && $attribute->getName() === 'tableFilters',
    )->mount();

    expect($list->tableFilters)->toBe([
        'category' => ['value' => '3'],
        'archived' => ['value' => '0'],
        'attention' => ['isActive' => '1'],
        'tags' => ['values' => ['4', '8']],
        'correlation' => ['id' => 'a+b & c'],
    ]);
});

it('only hides columns on the selected relation managers', function (string $column): void {
    $manager = new class extends RelationManager {};
    $other = new class extends RelationManager {};
    $field = $column::make('name')->hiddenOnRelationManager($manager::class);
    expect($field->table(new Table($manager))->isHidden())->toBeTrue()
        ->and($field->table(new Table($other))->isHidden())->toBeFalse();

    $field->hiddenOnRelationManager([$manager::class, $other::class]);
    expect($field->isHidden())->toBeTrue()
        ->and($field->table(new Table(new ListRecords))->isHidden())->toBeFalse();
})->with(['text' => [TextColumn::class], 'image' => [ImageColumn::class]]);

it('respects disabled table modifiers and existing column macros', function (): void {
    $macros = new ReflectionProperty(Column::class, 'macros');
    $original = $macros->getValue();

    try {
        Column::flushMacros();
        config(['filament-support.modifiers.tables' => false]);
        (new FilamentSupportServiceProvider(app()))->bootingPackage();
        expect(Column::hasMacro('hiddenOnRelationManager'))->toBeFalse();

        Column::macro('hiddenOnRelationManager', fn (): string => 'custom');
        FilamentTables::call();
        expect(ImageColumn::make('logo')->__call('hiddenOnRelationManager', []))->toBe('custom');
    } finally {
        $macros->setValue(null, $original);
    }
});

it('applies search shortcuts to one panel and detects the platform lazily', function (): void {
    $panel = Panel::make();
    expect(GlobalSearchShortcuts::apply($panel))->toBe($panel)
        ->and($panel->getGlobalSearchKeyBindings())->toBe(['command+k', 'ctrl+k'])
        ->and(Panel::make()->getGlobalSearchKeyBindings())->toBe([]);

    request()->headers->remove('User-Agent');
    expect($panel->getGlobalSearchFieldSuffix())->toBeNull();

    foreach (['Macintosh' => '⌘K', 'Windows' => 'CTRL+K', 'Linux' => 'CTRL+K', 'Unknown' => null] as $agent => $suffix) {
        request()->headers->set('User-Agent', $agent);
        expect($panel->getGlobalSearchFieldSuffix())->toBe($suffix);
    }
});
