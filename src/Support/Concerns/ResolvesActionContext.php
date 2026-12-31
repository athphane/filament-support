<?php

namespace Athphane\FilamentSupport\Support\Concerns;

use Athphane\FilamentSupport\Enums\ActionIconAlias;
use BackedEnum;
use Filament\Actions\Action;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/** @internal Follow the icon fallback used by Filament's current action view. */
trait ResolvesActionContext
{
    /** Button groups render ordinary buttons, while dropdowns use grouped icons. */
    public function usesContextIcon(Action $action): bool
    {
        return $action->getView() === Action::GROUPED_VIEW
            ? $action->hasGroupedIcon()
            : $action->hasTableIcon() && $action->hasTable();
    }

    /** Resolve the visible icon without evaluating unused table or dropdown callbacks. */
    public function resolveIcon(Action $action): string|BackedEnum|Htmlable|null
    {
        return $this->resolveWithContext($action, null);
    }

    /** Inherit the current trigger's icon, then try the modal alias and optional fallback. */
    public function resolveModalSubmit(
        Action $trigger,
        string|BackedEnum|Htmlable|null $fallback = null,
        bool $inherit = true,
    ): string|BackedEnum|Htmlable|null {
        return $inherit
            ? $this->resolveWithContext($trigger, ActionIconAlias::ModalSubmit, $fallback)
            : $this->resolveAlias(ActionIconAlias::ModalSubmit, $fallback);
    }

    private function resolveWithContext(
        Action $action,
        ?ActionIconAlias $alias,
        string|BackedEnum|Htmlable|null $fallback = null,
    ): string|BackedEnum|Htmlable|null {
        // Filament returns null for icon(null) and the supplied default for an unset icon.
        static $missing = new HtmlString('');
        $icon = $action->getIcon(default: $missing);
        if ($icon !== $missing) {
            return $icon;
        }

        $icon = $action->getView() === Action::GROUPED_VIEW
            ? $action->getGroupedIcon()
            : ($action->hasTableIcon() && $action->hasTable() ? $action->getTableIcon() : null);

        return $icon ?? ($alias ? $this->resolveAlias($alias, $fallback) : null);
    }
}
