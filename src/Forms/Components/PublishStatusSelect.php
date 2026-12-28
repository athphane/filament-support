<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Forms\Components\Concerns\HasPublishStatuses;
use Filament\Forms\Components\Select;

class PublishStatusSelect extends Select
{
    use HasPublishStatuses;

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Status'))
            ->options($this->draftStatus::class)
            ->defaultUsingPublishPolicy()
            ->required();
    }
}
