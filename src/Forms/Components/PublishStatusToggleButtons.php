<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Athphane\FilamentSupport\Forms\Components\Concerns\HasPublishStatuses;
use BackedEnum;
use Filament\Forms\Components\ToggleButtons;

class PublishStatusToggleButtons extends ToggleButtons
{
    use HasPublishStatuses;

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Status'))
            ->options($this->draftStatus::class)
            ->default(static fn (self $component): BackedEnum => $component->draftStatus)
            ->inline()
            ->required();
    }
}
