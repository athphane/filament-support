<?php

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Ide;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

it('styles custom actions explicitly without changing their behavior', function (ActionAppearance $preset, Heroicon $icon): void {
    $action = Action::make('custom')->label('Keep')->url('/example')->color('danger')->requiresConfirmation();

    expect($action->appearance($preset))->toBe($action)
        ->and($action->getIcon())->toBe($icon)
        ->and($action->getLabel())->toBe('Keep')
        ->and($action->getUrl())->toBe('/example')
        ->and($action->getColor())->toBe('danger')
        ->and($action->isConfirmationRequired())->toBeTrue()
        ->and($action->icon(null)->getIcon())->toBeNull();
})->with([
    [ActionAppearance::Download, Heroicon::OutlinedArrowDownTray],
    [ActionAppearance::OpenExternal, Heroicon::OutlinedArrowTopRightOnSquare],
    [ActionAppearance::Print, Heroicon::OutlinedPrinter],
    [ActionAppearance::SendEmail, Heroicon::OutlinedEnvelope],
    [ActionAppearance::Refresh, Heroicon::OutlinedArrowPath],
    [ActionAppearance::Archive, Heroicon::OutlinedArchiveBox],
    [ActionAppearance::Revoke, Heroicon::OutlinedNoSymbol],
    [ActionAppearance::Preview, Heroicon::OutlinedEye],
]);

it('keeps the legacy position and supports overrides on native and IDE actions', function (): void {
    $action = EditAction::make();
    expect($action->getIconPosition())->toBe(IconPosition::After)
        ->and($action->iconStart()->getIconPosition())->toBe(IconPosition::Before)
        ->and($action->iconEnd()->getIconPosition())->toBe(IconPosition::After)
        ->and(Ide\Action::make('pdf')->appearance(ActionAppearance::Print)->iconStart()->getIcon())->toBe(Heroicon::OutlinedPrinter);

    config(['filament-support.actions.icon_position' => IconPosition::Before]);
    expect(Action::make('download')->getIconPosition())->toBe(IconPosition::Before)
        ->and(Action::make('download')->getIcon())->toBeNull();
});

it('combines partial app settings with the preset and isolates modal and form positions', function (): void {
    config(['filament-support.actions' => [
        'enabled' => true,
        'icon_position' => IconPosition::Before,
        'forms' => ['save' => 'custom-save', 'icon_position' => IconPosition::After],
        'modals' => ['cancel' => 'custom-cancel'],
    ]]);

    $save = Action::make('save')->submit('save')->livewire(new EditRecord);
    $edit = EditAction::make();
    expect($save->getIcon())->toBe('custom-save')
        ->and($save->getIconPosition())->toBe(IconPosition::After)
        ->and($edit->getIcon())->toBe(Heroicon::OutlinedPencilSquare)
        ->and($edit->getModalSubmitAction()->getIcon())->toBe(Heroicon::OutlinedPencilSquare)
        ->and($edit->getModalCancelAction()->getIcon())->toBe('custom-cancel')
        ->and($edit->getModalCancelAction()->getIconPosition())->toBe(IconPosition::Before);
});

it('can opt out of form and modal styling independently of standard icons', function (): void {
    config(['filament-support.actions' => [
        'enabled' => true,
        'forms' => ['enabled' => false],
        'modals' => ['enabled' => false],
    ]]);

    expect(Action::make('save')->submit('save')->livewire(new EditRecord)->getIcon())->toBeNull()
        ->and(EditAction::make()->getIcon())->toBe(Heroicon::OutlinedPencilSquare)
        ->and(Action::make('archive')->appearance(ActionAppearance::Archive)->getModalSubmitAction()->getIcon())->toBeNull();
});

it('renders a button icon on the configured side of its label', function (): void {
    $action = Action::make('example')->button()->label('Example label')->url('/example')
        ->icon(new HtmlString('<svg data-example-icon></svg>'));

    expect($action->toHtml())->toMatch('/Example label.*data-example-icon/s')
        ->and($action->iconStart()->toHtml())->toMatch('/data-example-icon.*Example label/s');
});
