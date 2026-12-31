<?php

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Enums\ActionIconAlias;
use Athphane\FilamentSupport\Support\ActionDefaults;
use Filament\Actions\Action;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

it('assigns distinct Filament aliases to the concrete action classes, form keys and appearances', function (): void {
    foreach (array_keys(ActionDefaults::ICONS) as $class) {
        $name = Str::beforeLast(class_basename($class), 'Action');
        expect(ActionIconAlias::forStandard($class)?->name)->toBe($name);
    }

    expect(ActionIconAlias::forStandard(Action::class))->toBeNull()
        ->and(ActionIconAlias::forForm('create'))->toBe(ActionIconAlias::FormCreate)
        ->and(ActionIconAlias::forForm('create_another'))->toBe(ActionIconAlias::CreateAnother)
        ->and(ActionIconAlias::forForm('save'))->toBe(ActionIconAlias::Save)
        ->and(ActionIconAlias::forForm('cancel'))->toBe(ActionIconAlias::Cancel)
        ->and(ActionIconAlias::forForm('custom'))->toBeNull();

    foreach (ActionAppearance::cases() as $appearance) {
        expect(ActionIconAlias::forAppearance($appearance)->name)->toBe($appearance->name);
    }

    foreach (ActionIconAlias::cases() as $alias) {
        expect($alias->value)->toBe('filament-support::actions.'.Str::kebab($alias->name));
    }
});

it('supports late registration and replacement through Filament’s native icon registry', function (): void {
    $save = ActionIconAlias::Save->value;

    expect(FilamentIcon::resolve($save))->toBeNull();

    FilamentIcon::register([$save => Heroicon::OutlinedCheck]);
    expect(FilamentIcon::resolve($save))->toBe(Heroicon::OutlinedCheck);

    $cancel = new HtmlString('<svg></svg>');
    FilamentIcon::register([
        $save => Heroicon::ArrowDownOnSquareStack,
        ActionIconAlias::ModalSubmit->value => 'app-submit',
        ActionIconAlias::ModalCancel->value => $cancel,
    ]);

    expect(FilamentIcon::resolve($save))->toBe(Heroicon::ArrowDownOnSquareStack)
        ->and(FilamentIcon::resolve(ActionIconAlias::ModalSubmit->value))->toBe('app-submit')
        ->and(FilamentIcon::resolve(ActionIconAlias::ModalCancel->value))->toBe($cancel)
        ->and(FilamentIcon::resolve(ActionIconAlias::Cancel->value))->toBeNull();
});
