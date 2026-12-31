<?php

namespace Athphane\FilamentSupport\Enums;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;

/** Register the alias value with FilamentIcon to customize an action icon. */
enum ActionIconAlias: string
{
    case Create = 'filament-support::actions.create';
    case Edit = 'filament-support::actions.edit';
    case View = 'filament-support::actions.view';
    case Delete = 'filament-support::actions.delete';
    case Restore = 'filament-support::actions.restore';
    case ForceDelete = 'filament-support::actions.force-delete';
    case DeleteBulk = 'filament-support::actions.delete-bulk';
    case RestoreBulk = 'filament-support::actions.restore-bulk';
    case ForceDeleteBulk = 'filament-support::actions.force-delete-bulk';

    case FormCreate = 'filament-support::actions.form-create';
    case CreateAnother = 'filament-support::actions.create-another';
    case Save = 'filament-support::actions.save';
    case Cancel = 'filament-support::actions.cancel';

    case ModalSubmit = 'filament-support::actions.modal-submit';
    case ModalCancel = 'filament-support::actions.modal-cancel';

    case Download = 'filament-support::actions.download';
    case OpenExternal = 'filament-support::actions.open-external';
    case Print = 'filament-support::actions.print';
    case SendEmail = 'filament-support::actions.send-email';
    case Refresh = 'filament-support::actions.refresh';
    case Archive = 'filament-support::actions.archive';
    case Revoke = 'filament-support::actions.revoke';
    case Preview = 'filament-support::actions.preview';

    /** Match only supported concrete action classes. */
    public static function forStandard(string $class): ?self
    {
        return match ($class) {
            CreateAction::class => self::Create,
            EditAction::class => self::Edit,
            ViewAction::class => self::View,
            DeleteAction::class => self::Delete,
            RestoreAction::class => self::Restore,
            ForceDeleteAction::class => self::ForceDelete,
            DeleteBulkAction::class => self::DeleteBulk,
            RestoreBulkAction::class => self::RestoreBulk,
            ForceDeleteBulkAction::class => self::ForceDeleteBulk,
            default => null,
        };
    }

    /** Resolve the form config key, independent of the form button's name. */
    public static function forForm(string $key): ?self
    {
        return match ($key) {
            'create' => self::FormCreate,
            'create_another' => self::CreateAnother,
            'save' => self::Save,
            'cancel' => self::Cancel,
            default => null,
        };
    }

    /** Return the alias corresponding to an explicit appearance preset. */
    public static function forAppearance(ActionAppearance $appearance): self
    {
        return match ($appearance) {
            ActionAppearance::Download => self::Download,
            ActionAppearance::OpenExternal => self::OpenExternal,
            ActionAppearance::Print => self::Print,
            ActionAppearance::SendEmail => self::SendEmail,
            ActionAppearance::Refresh => self::Refresh,
            ActionAppearance::Archive => self::Archive,
            ActionAppearance::Revoke => self::Revoke,
            ActionAppearance::Preview => self::Preview,
        };
    }
}
