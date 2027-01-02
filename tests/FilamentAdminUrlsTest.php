<?php

use Athphane\FilamentSupport\Traits\FilamentAdminUrls;
use Illuminate\Database\Eloquent\Model;

it('skips admin URLs for models that disable them', function (): void {
    $model = new class extends Model
    {
        use FilamentAdminUrls;

        public function disableAdminUrlGeneration(): bool
        {
            return true;
        }
    };

    expect($model->getAdminUrl())->toBeNull()
        ->and($model->getAuthorizedAdminUrl())->toBeNull();
});
