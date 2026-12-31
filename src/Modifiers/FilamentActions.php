<?php

namespace Athphane\FilamentSupport\Modifiers;

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Support\ActionDefaults;
use Athphane\FilamentSupport\Support\FormActionDefaults;
use Athphane\FilamentSupport\Support\ModalActionDefaults;
use Athphane\FilamentSupport\Support\StandardActionDefaults;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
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

            if (empty($settings['enabled'])) {
                return;
            }

            $forms = ($settings['forms'] ?? []) + ActionDefaults::FORMS;
            if ($forms['enabled']) {
                FormActionDefaults::apply($action, $forms);
            }

            $modals = ($settings['modals'] ?? []) + ActionDefaults::MODALS;
            if ($modals['enabled']) {
                ModalActionDefaults::apply($action, $modals);
            }
        });

        // Bulk actions set icons during their own setUp(), after base Action configuration.
        foreach (array_keys(ActionDefaults::ICONS) as $class) {
            $class::configureUsing(static function (Action $action): void {
                $settings = config('filament-support.actions', []);
                if (! empty($settings['enabled'])) {
                    StandardActionDefaults::apply($action, ($settings['icons'] ?? []) + ActionDefaults::ICONS);
                } elseif ($action instanceof CreateAction) {
                    $action->icon(Heroicon::Plus);
                } elseif ($action instanceof DeleteAction) {
                    $action->icon(Heroicon::OutlinedTrash);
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
                return $this->icon($appearance->icon());
            });
        }
    }
}
