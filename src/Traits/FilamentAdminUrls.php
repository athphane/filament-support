<?php

namespace Athphane\FilamentSupport\Traits;

use Athphane\FilamentSupport\Support\ResourceUrlResolver;
use Filament\Facades\Filament;

trait FilamentAdminUrls
{
    /*
     * Get the admin URL for the model record.
     *
     * @return string|null
     */
    public function getAdminUrl(string $action = 'edit'): ?string
    {
        // Return null if Model specifies not to generate admin URLs
        if ($this->disableAdminUrlGeneration()) {
            return null;
        }

        $modelResource = Filament::getModelResource($this);

        // If the model resource is not registered, return null
        if (! $modelResource) {
            return null;
        }

        $pages = $modelResource::getPages();

        // if custom input fails go back to edit
        if (! array_key_exists($action, $pages)) {
            $action = 'edit';
        }

        if (! array_key_exists($action, $pages)) {
            return null;
        }

        return $modelResource::getUrl($action, ['record' => $this]);
    }

    /** Require permission for the requested record page without an implicit fallback. */
    public function getAuthorizedAdminUrl(string $action = 'view'): ?string
    {
        if ($this->disableAdminUrlGeneration() || ! in_array($action, ['view', 'edit'], true)) {
            return null;
        }

        return ResourceUrlResolver::for($this)->page($action)->resolve();
    }

    /**
     * Disable admin URL generation for the Model.
     */
    public function disableAdminUrlGeneration(): bool
    {
        return false;
    }
}
