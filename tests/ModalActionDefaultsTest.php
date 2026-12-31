<?php

use Athphane\FilamentSupport\Enums\ActionIconAlias;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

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
    expect($trigger->getModalSubmitAction()->getIcon())->toBe('table-icon');
    ActionGroup::make([$trigger])->getActions();
    expect($trigger->getModalSubmitAction()->getIcon())->toBe('group-icon')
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

it('matches dropdown and button group icons to their actual views', function (): void {
    $icon = new HtmlString('<svg data-edit-icon></svg>');
    config(['filament-support.actions.icons' => [EditAction::class => $icon]]);
    $edit = EditAction::make()->label('Edit')->url('/edit');
    $button = ActionGroup::make([clone $edit])->buttonGroup()->getActions()[0];
    $dropdown = ActionGroup::make([clone $edit])->getActions()[0];
    $tableDropdown = ActionGroup::make([(clone $edit)->table(new Table(new ListRecords))->groupedIcon(null)])->getActions()[0];

    expect($button->toHtml())->toContain('data-edit-icon')
        ->and($button->getModalSubmitAction()->getIcon())->toBe($icon)
        ->and($dropdown->getModalSubmitAction()->getIcon())->toBe(Heroicon::PencilSquare)
        ->and($tableDropdown->getModalSubmitAction()->getIcon())->toBe($icon);
});

it('skips expensive contextual callbacks when the explicit icon wins or was suppressed', function (): void {
    $lookup = function (): string {
        DB::select('select 1');

        return 'context';
    };

    $table = Action::make('table')->table(new Table(new ListRecords))->tableIcon($lookup);
    $dropdown = ActionGroup::make([Action::make('menu')->groupedIcon($lookup)])->getActions()[0];

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        foreach ([$table, $dropdown] as $trigger) {
            expect($trigger->icon('explicit')->getModalSubmitAction()->getIcon())->toBe('explicit')
                ->and($trigger->icon(null)->getModalSubmitAction()->getIcon())->toBeNull();
        }

        expect(DB::getQueryLog())->toHaveCount(0)
            ->and($dropdown->icon(fn () => null)->getModalSubmitAction()->getIcon())->toBe('context')
            ->and(DB::getQueryLog())->toHaveCount(1);
    } finally {
        DB::disableQueryLog();
    }
});

it('uses a configured fallback only for missing submit icons', function (): void {
    expect(Action::make('blank')->getModalSubmitAction()->getIcon())->toBeNull();
    config(['filament-support.actions.modals.submit_fallback' => Heroicon::OutlinedCheck]);

    $trigger = Action::make('saveView');
    expect($trigger->getModalSubmitAction()->getIcon())->toBe(Heroicon::OutlinedCheck)
        ->and($trigger->icon(fn () => null)->getModalSubmitAction()->getIcon())->toBe(Heroicon::OutlinedCheck)
        ->and($trigger->icon(null)->getModalSubmitAction()->getIcon())->toBeNull()
        ->and($trigger->icon('trigger')->getModalSubmitAction()->getIcon())->toBe('trigger')
        ->and($trigger->modalSubmitAction(fn (Action $action) => $action->icon(null))->getModalSubmitAction()->getIcon())->toBeNull();

    config(['filament-support.actions.modals.inherit_action_icon' => false]);
    expect(Action::make('other')->icon('trigger')->getModalSubmitAction()->getIcon())->toBe(Heroicon::OutlinedCheck);
});

it('honors modal aliases registered after setup without caching stale icon results', function (): void {
    config(['filament-support.actions.modals.submit_fallback' => 'fallback']);
    $trigger = Action::make('publish');
    expect($trigger->getModalSubmitAction()->getIcon())->toBe('fallback')
        ->and($trigger->getModalCancelAction()->getIcon())->toBe(Heroicon::OutlinedXMark);

    FilamentIcon::register([
        ActionIconAlias::ModalSubmit->value => 'confirm',
        ActionIconAlias::ModalCancel->value => 'dismiss',
    ]);

    expect($trigger->getModalSubmitAction()->getIcon())->toBe('confirm')
        ->and($trigger->getModalCancelAction()->getIcon())->toBe('dismiss')
        ->and($trigger->icon('trigger')->getModalSubmitAction()->getIcon())->toBe('trigger');
});
