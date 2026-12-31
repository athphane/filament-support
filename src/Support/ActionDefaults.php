<?php

namespace Athphane\FilamentSupport\Support;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;

/** @internal Defaults also apply when an application publishes only part of the config. */
final class ActionDefaults
{
    public const ICONS = [
        CreateAction::class => Heroicon::OutlinedPlus,
        EditAction::class => Heroicon::OutlinedPencilSquare,
        ViewAction::class => Heroicon::OutlinedEye,
        DeleteAction::class => Heroicon::OutlinedTrash,
        RestoreAction::class => Heroicon::OutlinedArrowUturnLeft,
        ForceDeleteAction::class => Heroicon::OutlinedTrash,
        DeleteBulkAction::class => Heroicon::OutlinedTrash,
        RestoreBulkAction::class => Heroicon::OutlinedArrowUturnLeft,
        ForceDeleteBulkAction::class => Heroicon::OutlinedTrash,
    ];

    public const FORMS = [
        'enabled' => true,
        'icon_position' => null,
        'create' => Heroicon::OutlinedPlus,
        'create_another' => Heroicon::OutlinedPlusCircle,
        'save' => Heroicon::OutlinedCheck,
        'cancel' => Heroicon::OutlinedXMark,
    ];

    public const MODALS = [
        'enabled' => true,
        'icon_position' => null,
        'inherit_action_icon' => true,
        'submit_fallback' => null,
        'cancel' => Heroicon::OutlinedXMark,
    ];
}
