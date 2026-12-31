<?php

namespace Athphane\FilamentSupport\Support;

use Filament\Actions\Action;

/** @internal Configure only Filament's generated modal footer buttons. */
final class ModalActionDefaults
{
    /** @param array<string, mixed> $settings */
    public static function apply(Action $action, array $settings): void
    {
        $inherit = $settings['inherit_action_icon'] ?? false;
        $cancel = $settings['cancel'] ?? null;
        $position = $settings['icon_position'] ?? null;

        if ($inherit || $position !== null) {
            // Filament injects the footer button by name and the current trigger by type.
            $action->modalSubmitAction(static function (Action $action, Action $trigger) use ($inherit, $position): Action {
                if ($inherit) {
                    $fallback = $trigger->getGroup() !== null || $trigger->getView() === Action::GROUPED_VIEW
                        ? $trigger->getGroupedIcon()
                        : ($trigger->hasTable() ? $trigger->getTableIcon() : null);

                    $action->icon($trigger->getIcon(default: $fallback));
                }

                if ($position !== null) {
                    $action->iconPosition($position);
                }

                return $action;
            });
        }

        if ($cancel !== null || $position !== null) {
            $action->modalCancelAction(static function (Action $action) use ($cancel, $position): Action {
                if ($cancel !== null) {
                    $action->icon($cancel);
                }

                if ($position !== null) {
                    $action->iconPosition($position);
                }

                return $action;
            });
        }
    }
}
