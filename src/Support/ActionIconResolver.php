<?php

namespace Athphane\FilamentSupport\Support;

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Enums\ActionIconAlias;
use Athphane\FilamentSupport\Support\Concerns\ResolvesActionContext;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Contracts\Support\Htmlable;

/** Request-scoped icon resolution. Only configuration and reusable callbacks are cached. */
final class ActionIconResolver
{
    use ResolvesActionContext;

    private ?array $settings = null;

    private array $forms;

    private array $icons;

    private array $modalCallbacks;

    /** @var array<class-string<Action>, Closure> */
    private array $standard = [];

    public function __construct(private readonly bool $cache = true) {}

    /** Resolve the current registry value, including aliases registered after boot. */
    public function resolveAlias(ActionIconAlias $alias, string|BackedEnum|Htmlable|null $fallback = null): string|BackedEnum|Htmlable|null
    {
        return FilamentIcon::getFacadeRoot()->resolve($alias->value) ?? $fallback;
    }

    /** Select the native alias or the preset’s built-in icon. */
    public function resolveAppearance(ActionAppearance $appearance): string|BackedEnum|Htmlable
    {
        return $this->resolveAlias(ActionIconAlias::forAppearance($appearance), $appearance->icon());
    }

    /** @internal Apply the enabled preset to a newly constructed action. */
    public function configure(Action $action, array $settings): void
    {
        $this->prepare($settings);

        if ($action::class === Action::class && $this->forms['enabled']) {
            FormActionDefaults::apply($action, $this->forms, $this);
        } elseif (! $action instanceof BulkAction) {
            $this->applyStandard($action);
        }

        [$submit, $cancel] = $this->modalCallbacks;
        if ($submit !== null) {
            $action->modalSubmitAction($submit);
        }
        if ($cancel !== null) {
            $action->modalCancelAction($cancel);
        }
    }

    /** @internal Bulk actions assign their own icon during concrete setup. */
    public function configureBulk(BulkAction $action, array $settings): void
    {
        $this->prepare($settings);
        $this->applyStandard($action);
    }

    private function prepare(array $settings): void
    {
        if ($this->cache && $this->settings === $settings) {
            return;
        }

        $this->settings = $settings;
        $this->standard = [];
        $this->icons = ($settings['icons'] ?? []) + ActionDefaults::ICONS;
        $this->forms = ($settings['forms'] ?? []) + ActionDefaults::FORMS;
        $modals = ($settings['modals'] ?? []) + ActionDefaults::MODALS;
        $this->modalCallbacks = $modals['enabled'] ? ModalActionDefaults::callbacks($modals, $this) : [null, null];
    }

    private function applyStandard(Action $action): void
    {
        $class = $action::class;
        if (! isset($this->icons[$class])) {
            return;
        }

        // A previously registered app callback can set an icon or explicitly suppress it.
        if (! $action instanceof BulkAction && ($action->hasIcon() || $action->getIcon(default: 'unset') === null)) {
            return;
        }

        if (! isset($this->standard[$class])) {
            $alias = ActionIconAlias::forStandard($class);
            if ($alias === null) {
                return;
            }

            $icon = $this->icons[$class];
            $this->standard[$class] = fn (Action $action) => $this->usesContextIcon($action) ? null : $this->resolveAlias($alias, $icon);
        }

        $action->icon($this->standard[$class]);
    }
}
