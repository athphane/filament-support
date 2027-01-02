<?php

namespace Athphane\FilamentSupport\Actions;

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Support\ActionIconResolver;
use Athphane\FilamentSupport\Support\ResourceUrlResolver;
use Athphane\FilamentSupport\Support\SafeUrl;
use Filament\Actions\Action;
use Filament\Support\Enums\IconPosition;
use Illuminate\Database\Eloquent\Model;

/** A notification button for an authorized resource or an application-provided URL. */
class NotificationRecordAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'view';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->button()
            ->label(__('View'))
            ->icon(static fn () => app(ActionIconResolver::class)->resolveAppearance(ActionAppearance::OpenExternal))
            ->iconPosition(IconPosition::After)
            ->openUrlInNewTab()
            ->close();
    }

    /** Resolve the link when Filament serializes the notification. */
    public function forRecord(Model|ResourceUrlResolver|null $record, ?string $page = null): static
    {
        $resolver = $record instanceof ResourceUrlResolver ? clone $record : ResourceUrlResolver::for($record);
        if ($page !== null) {
            $resolver->page($page);
        }

        return $this->url(static fn (): ?string => $resolver->resolve());
    }

    /** Filament drops hidden actions before storing a notification. */
    public function isHidden(): bool
    {
        return parent::isHidden() || $this->getUrl() === null;
    }

    /** Accept only HTTP(S) and root-relative links. */
    public function getUrl(): ?string
    {
        if (! $this->isAuthorized()) {
            return null;
        }

        return SafeUrl::resolve(parent::getUrl());
    }
}
