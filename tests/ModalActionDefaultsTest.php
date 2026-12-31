<?php

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

beforeEach(function (): void {
    config([
        'filament-support.actions.enabled' => true,
        'filament-support.actions.modals' => ['icon_position' => IconPosition::Before],
    ]);
});

it('styles only generated modal buttons and preserves their native behaviors', function (): void {
    $modal = Action::make('archive')->icon(Heroicon::OutlinedArchiveBox)->color('danger')->requiresConfirmation();
    $submit = $modal->getModalSubmitAction();
    $cancel = $modal->getModalCancelAction();

    expect($submit->getIcon())->toBe(Heroicon::OutlinedArchiveBox)
        ->and($submit->getIconPosition())->toBe(IconPosition::Before)
        ->and($submit->getFormToSubmit())->toBe('callMountedAction')
        ->and($submit->getColor())->toBe('danger')
        ->and($cancel->getIcon())->toBe(Heroicon::OutlinedXMark)
        ->and($cancel->getIconPosition())->toBe(IconPosition::Before)
        ->and($cancel->shouldClose())->toBeTrue()
        ->and(Action::make('submit')->getIcon())->toBeNull()
        ->and(Action::make('cancel')->getIcon())->toBeNull()
        ->and($modal->makeModalSubmitAction('extra')->getIcon())->toBeNull();
});

it('inherits icons from the actual cloned trigger including table and grouped fallbacks', function (): void {
    $trigger = Action::make('download')
        ->icon(fn (Action $action): string => $action->getName())
        ->tableIcon('table-icon')
        ->groupedIcon('group-icon');
    $clone = (clone $trigger)->name('copy');

    expect($clone->getModalSubmitAction()->getIcon())->toBe('copy')
        ->and($trigger->getModalSubmitAction()->getIcon())->toBe('download');

    $trigger->icon(fn () => null)->table(new Table(new ListRecords));
    expect($trigger->getModalSubmitAction()->getIcon())->toBe('table-icon')
        ->and($trigger->group(ActionGroup::make([]))->getModalSubmitAction()->getIcon())->toBe('group-icon')
        ->and($trigger->icon(null)->getModalSubmitAction()->getIcon())->toBeNull();
});

it('respects explicit modal actions, disabled buttons and native view behavior', function (): void {
    $trigger = Action::make('custom')->icon('original')
        ->modalSubmitAction(fn (Action $action) => $action->icon('other')->iconPosition(IconPosition::After))
        ->modalCancelAction(false);

    expect($trigger->getModalSubmitAction()->getIcon())->toBe('other')
        ->and($trigger->getModalSubmitAction()->getIconPosition())->toBe(IconPosition::After)
        ->and($trigger->getModalCancelAction())->toBeNull()
        ->and(ViewAction::make()->getModalSubmitAction())->toBeNull();
});

it('allows positioning without adding either modal icon', function (): void {
    config(['filament-support.actions.modals' => ['inherit_action_icon' => false, 'cancel' => null]]);
    $trigger = Action::make('archive')->icon('archive');

    expect($trigger->getModalSubmitAction()->getIcon())->toBeNull()
        ->and($trigger->getModalCancelAction()->getIcon())->toBeNull()
        ->and($trigger->getModalCancelAction()->getIconPosition())->toBe(IconPosition::After);
});

it('leaves both footer buttons alone when modal defaults are disabled', function (): void {
    config(['filament-support.actions.modals.enabled' => false]);
    $trigger = Action::make('archive')->icon('archive');

    expect($trigger->getModalSubmitAction()->getIcon())->toBeNull()
        ->and($trigger->getModalCancelAction()->getIcon())->toBeNull()
        ->and($trigger->getModalCancelAction()->getIconPosition())->toBe(IconPosition::After);
});
