<?php

namespace Athphane\FilamentSupport\Tables\Concerns;

use Filament\Pages\Concerns\ExposesTableToWidgets;

trait ExposesFilteredTableToWidgets
{
    use ExposesTableToWidgets {
        getWidgetData as private nativeTableWidgetData;
    }

    /** @return array<string, mixed> */
    public function getWidgetData(): array
    {
        return [...$this->nativeTableWidgetData(), 'filterIds' => $this->filterIds];
    }
}
