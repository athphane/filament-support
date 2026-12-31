<?php

namespace Athphane\FilamentSupport\Support;

use Athphane\FilamentSupport\Enums\ActionIconAlias;
use Closure;
use Filament\Actions\Action;

/** @internal Configure only Filament's generated modal footer buttons. */
final class ModalActionDefaults
{
    /**
     * Prepare reusable callbacks without retaining the trigger or any record.
     *
     * @param  array<string, mixed>  $settings
     * @return array{Closure, ?Closure}
     */
    public static function callbacks(array $settings, ActionIconResolver $resolver): array
    {
        $inherit = $settings['inherit_action_icon'] ?? false;
        $fallback = $settings['submit_fallback'] ?? null;
        $cancel = $settings['cancel'] ?? null;
        $position = $settings['icon_position'] ?? null;

        // Filament injects the footer button by name and the current trigger by type.
        $submit = static function (Action $action, Action $trigger) use ($resolver, $inherit, $fallback, $position): Action {
            $icon = $resolver->resolveModalSubmit($trigger, $fallback, $inherit);
            if ($icon !== null) {
                $action->icon($icon);
            }

            if ($position !== null) {
                $action->iconPosition($position);
            }

            return $action;
        };

        $dismiss = static function (Action $action) use ($resolver, $cancel, $position): Action {
            if ($cancel !== null) {
                $action->icon($resolver->resolveAlias(ActionIconAlias::ModalCancel, $cancel));
            }

            if ($position !== null) {
                $action->iconPosition($position);
            }

            return $action;
        };

        return [$submit, $cancel !== null || $position !== null ? $dismiss : null];
    }
}
