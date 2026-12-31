<?php

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

it('retains the original action defaults until the expanded preset is enabled', function (): void {
    expect(CreateAction::make()->getIcon())->toBe(Heroicon::Plus)
        ->and(DeleteAction::make()->getIcon())->toBe(Heroicon::OutlinedTrash)
        ->and(EditAction::make()->getIcon())->toBeNull()
        ->and(DeleteBulkAction::make()->getIcon())->toBe(Heroicon::Trash);
});

it('applies the opt-in icons after native action setup', function (string $class, Heroicon $icon): void {
    config(['filament-support.actions.enabled' => true]);

    expect($class::make()->getIcon())->toBe($icon);
})->with([
    [CreateAction::class, Heroicon::OutlinedPlus],
    [EditAction::class, Heroicon::OutlinedPencilSquare],
    [ViewAction::class, Heroicon::OutlinedEye],
    [DeleteAction::class, Heroicon::OutlinedTrash],
    [RestoreAction::class, Heroicon::OutlinedArrowUturnLeft],
    [ForceDeleteAction::class, Heroicon::OutlinedTrash],
    [DeleteBulkAction::class, Heroicon::OutlinedTrash],
    [RestoreBulkAction::class, Heroicon::OutlinedArrowUturnLeft],
    [ForceDeleteBulkAction::class, Heroicon::OutlinedTrash],
]);

it('respects contextual icons when a cloned action is attached to a table or group', function (): void {
    config(['filament-support.actions.enabled' => true]);
    $table = new Table(new ListRecords);
    $original = EditAction::make();
    $row = (clone $original)->table($table);
    $grouped = (clone $original)->groupedIcon('custom-group');
    ActionGroup::make([$grouped])->getActions();

    expect($row->getIcon(default: $row->getTableIcon()))->toBe(Heroicon::PencilSquare)
        ->and($grouped->getIcon(default: $grouped->getGroupedIcon()))->toBe('custom-group')
        ->and($original->getIcon())->toBe(Heroicon::OutlinedPencilSquare)
        ->and(CreateAction::make()->table($table)->getIcon())->toBe(Heroicon::OutlinedPlus)
        ->and(DeleteBulkAction::make()->table($table)->getIcon())->toBe(Heroicon::OutlinedTrash);
});

it('honors partial class maps, opt-outs and explicit icons without matching action names', function (): void {
    config([
        'filament-support.actions.enabled' => true,
        'filament-support.actions.icons' => [EditAction::class => 'custom-pencil', ViewAction::class => null],
    ]);

    expect(EditAction::make()->getIcon())->toBe('custom-pencil')
        ->and(EditAction::make()->icon(fn () => 'explicit')->getIcon())->toBe('explicit')
        ->and(EditAction::make()->icon(null)->getIcon())->toBeNull()
        ->and(ViewAction::make()->getIcon())->toBeNull()
        ->and(CreateAction::make()->getIcon())->toBe(Heroicon::OutlinedPlus)
        ->and(Action::make('edit')->getIcon())->toBeNull();
});
