<?php

namespace Athphane\FilamentSupport\Modifiers;

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Support\ActionIconResolver;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;

class FilamentActions
{
    public static function call(): void
    {
        self::registerMacros();

        Action::configureUsing(static function (Action $action): void {
            $settings = config('filament-support.actions', []);
            $action->iconPosition($settings['icon_position'] ?? IconPosition::After);

            if (! empty($settings['enabled'])) {
                app(ActionIconResolver::class)->configure($action, $settings);
            }
        });

        foreach ([DeleteBulkAction::class, RestoreBulkAction::class, ForceDeleteBulkAction::class] as $class) {
            $class::configureUsing(static function (BulkAction $action): void {
                $settings = config('filament-support.actions', []);
                if (! empty($settings['enabled'])) {
                    app(ActionIconResolver::class)->configureBulk($action, $settings);
                }
            });
        }

        // Preserve the original configuration order for applications without the preset.
        foreach ([CreateAction::class, DeleteAction::class] as $class) {
            $class::configureUsing(static function (Action $action): void {
                if (! config('filament-support.actions.enabled', false)) {
                    $action->icon($action instanceof CreateAction ? Heroicon::Plus : Heroicon::OutlinedTrash);
                }
            });
        }
    }

    private static function registerMacros(): void
    {
        if (! Action::hasMacro('iconStart')) {
            Action::macro('iconStart', function (): Action {
                return $this->iconPosition(IconPosition::Before);
            });
        }

        if (! Action::hasMacro('iconEnd')) {
            Action::macro('iconEnd', function (): Action {
                return $this->iconPosition(IconPosition::After);
            });
        }

        if (! Action::hasMacro('appearance')) {
            Action::macro('appearance', function (ActionAppearance $appearance): Action {
                return $this->icon(app(ActionIconResolver::class)->resolveAppearance($appearance));
            });
        }
    }
}
