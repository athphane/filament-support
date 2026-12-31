<?php

use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Livewire\LivewireServiceProvider;

beforeEach(function (): void {
    app()->register(LivewireServiceProvider::class);
    config(['filament-support.actions' => [
        'enabled' => true,
        'forms' => ['icon_position' => IconPosition::Before],
    ]]);
});

/** @return list<Action> */
function resourceFormButtons(CreateRecord|EditRecord $page): array
{
    $page->previousUrl = '/records';
    $schema = Schema::make($page)->components([$page->getFormActionsContentComponent()]);

    return array_values($schema->getComponents()[0]->getChildComponents());
}

it('styles the native create page actions without changing their behavior', function (): void {
    [$create, $another, $cancel] = resourceFormButtons(new CreateRecord);

    expect($create->getIcon())->toBe(Heroicon::OutlinedPlus)
        ->and($create->getFormToSubmit())->toBe('create')
        ->and($another->getIcon())->toBe(Heroicon::OutlinedPlusCircle)
        ->and($another->getKeyBindings())->toBe(['mod+shift+s'])
        ->and($cancel->getIcon())->toBe(Heroicon::OutlinedXMark)
        ->and($cancel->hasAlpineClickHandler())->toBeTrue()
        ->and($cancel->getIconPosition())->toBe(IconPosition::Before);
});

it('styles edit page actions and lets local settings win', function (): void {
    [$save, $cancel] = resourceFormButtons(new EditRecord);

    expect($save->getIcon())->toBe(Heroicon::OutlinedCheck)
        ->and($save->getFormToSubmit())->toBe('save')
        ->and($cancel->getIcon())->toBe(Heroicon::OutlinedXMark)
        ->and($save->icon(Heroicon::ArrowDownOnSquareStack)->getIcon())->toBe(Heroicon::ArrowDownOnSquareStack)
        ->and($cancel->icon(null)->getIcon())->toBeNull()
        ->and($cancel->iconPosition(IconPosition::After)->getIconPosition())->toBe(IconPosition::After);
});

it('recognizes a relocated form submit button but ignores unrelated actions with the same names', function (): void {
    $edit = new EditRecord;
    $create = new CreateRecord;
    expect(Action::make('save')->submit('save')->livewire($edit)->getIcon())->toBe(Heroicon::OutlinedCheck);

    foreach ([
        Action::make()->name('later'),
        Action::make('save')->name('create')->submit('create')->livewire($create),
        Action::make('create')->livewire($create),
        Action::make('createAnother')->livewire($create),
        Action::make('save')->livewire($edit)->submit('preferences'),
        Action::make('save')->submit('save')->livewire($create),
        Action::make('cancel')->livewire($edit),
        Action::make('cancel')->parentAction(Action::make('archive'))->livewire($edit),
        Action::make('save')->submit('save'),
    ] as $unrelated) {
        expect($unrelated->getIcon())->toBeNull()
            ->and($unrelated->getIconPosition())->toBe(IconPosition::After);
    }
});

it('allows partial form settings, explicit nulls and disabling the form defaults', function (): void {
    config(['filament-support.actions.forms' => ['save' => 'custom-save', 'cancel' => null]]);
    [$save, $cancel] = resourceFormButtons(new EditRecord);

    expect($save->getIcon())->toBe('custom-save')
        ->and($save->getIconPosition())->toBe(IconPosition::After)
        ->and($cancel->getIcon())->toBeNull();

    config(['filament-support.actions.forms.enabled' => false]);
    expect(resourceFormButtons(new CreateRecord)[0]->getIcon())->toBeNull();

    config(['filament-support.actions' => ['enabled' => false]]);
    expect(resourceFormButtons(new EditRecord)[0]->getIcon())->toBeNull();
});
