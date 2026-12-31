<?php

namespace Athphane\FilamentSupport\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/** Open a public page or an application-provided preview in a new tab. */
class ViewOnWebsiteAction extends Action
{
    protected string|Closure|null $previewUrl = null;

    protected bool|Closure $usePreview = false;

    public static function getDefaultName(): ?string
    {
        return 'view-on-website';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(static fn (self $action): string => $action->isPreview() ? __('Preview on Website') : __('View on Website'))
            ->icon(Heroicon::ArrowTopRightOnSquare)
            ->openUrlInNewTab();
    }

    /** Evaluate the preview URL only when the application explicitly selects it. */
    public function previewUrl(string|Closure $url, bool|Closure $when): static
    {
        $this->previewUrl = $url;
        $this->usePreview = $when;

        return $this;
    }

    protected function isPreview(): bool
    {
        return (bool) $this->evaluate($this->usePreview);
    }

    /** Accept HTTP(S) links and root-relative paths. */
    public function getUrl(): ?string
    {
        if (! $this->isAuthorized() || $this->hasModal()) {
            return null;
        }

        $url = $this->isPreview() ? $this->evaluate($this->previewUrl) : parent::getUrl();

        if (! is_string($url) || str_contains($url, '\\') || preg_match('/[[:cntrl:]]/', $url)) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }

        return preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
