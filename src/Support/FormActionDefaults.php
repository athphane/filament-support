<?php

namespace Athphane\FilamentSupport\Support;

use Athphane\FilamentSupport\Enums\ActionIconAlias;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Actions;
use Filament\Support\Enums\IconPosition;
use Illuminate\Contracts\Support\Htmlable;
use LogicException;

/** @internal Applies defaults after Filament attaches actions to a resource page. */
final class FormActionDefaults
{
    /** @param array<string, mixed> $settings */
    public static function apply(Action $action, array $settings, ActionIconResolver $resolver): void
    {
        if ($action::class !== Action::class) {
            return;
        }

        try {
            $name = $action->getName();
        } catch (LogicException) {
            // Filament permits setting the name after make().
            return;
        }

        $key = match ($name) {
            'createAnother' => 'create_another',
            'create', 'save', 'cancel' => $name,
            default => null,
        };

        if ($key === null) {
            return;
        }

        if (isset($settings[$key]) && ! $action->hasIcon()) {
            $icon = $settings[$key];
            $alias = ActionIconAlias::forForm($key);
            $action->icon(static fn (Action $action): string|BackedEnum|Htmlable|null => self::matches($action, $name) ? $resolver->resolveAlias($alias, $icon) : null);
        }

        if (isset($settings['icon_position'])) {
            $position = $settings['icon_position'];
            $fallback = $action->getIconPosition();
            $action->iconPosition(static fn (Action $action): IconPosition|string => self::matches($action, $name) ? $position : $fallback);
        }
    }

    private static function matches(Action $action, string $name): bool
    {
        if ($action->getName() !== $name || $action->getParentAction() || $action->getTable()) {
            return false;
        }

        $page = $action->getLivewire();
        $matchesPage = match ($name) {
            'create', 'createAnother' => $page instanceof CreateRecord,
            'save' => $page instanceof EditRecord,
            'cancel' => $page instanceof CreateRecord || $page instanceof EditRecord,
            default => false,
        };

        if (! $matchesPage) {
            return false;
        }

        // Resource pages can move their submit button into another section.
        if (in_array($name, ['create', 'save'], true) && $action->getFormToSubmit() === $name) {
            return true;
        }

        $component = $action->getSchemaComponent();

        return $component instanceof Actions && $component->getKey(isAbsolute: false) === 'form-actions';
    }
}
