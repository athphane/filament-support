<?php

namespace Athphane\FilamentSupport\Traits;

/** @internal Shared coordinate settings and hydration for the field and map. */
trait HasCoordinateState
{
    protected float $defaultLatitude = 4.1749020562625;

    protected float $defaultLongitude = 73.507861196995;

    protected int $mapHeight = 400;

    public function defaultCoordinates(float $lat, float $lng): static
    {
        $this->defaultLatitude = $lat;
        $this->defaultLongitude = $lng;

        return $this;
    }

    public function mapHeight(int $height): static
    {
        $this->mapHeight = $height;

        return $this;
    }

    public function getDefaultLatitude(): float
    {
        return $this->defaultLatitude;
    }

    public function getDefaultLongitude(): float
    {
        return $this->defaultLongitude;
    }

    public function getMapHeight(): int
    {
        return $this->mapHeight;
    }

    protected function hydrateCoordinates(mixed $state, mixed $record): void
    {
        $state ??= data_get($record, $this->getName());

        if (is_array($state) && isset($state['lat'], $state['lng'])) {
            $this->state($state);

            return;
        }

        $latitude = data_get($state, 'latitude');
        $longitude = data_get($state, 'longitude');

        if ($latitude === null || $longitude === null) {
            $latitude = $this->getDefaultLatitude();
            $longitude = $this->getDefaultLongitude();
        }

        $this->state(['lat' => $latitude, 'lng' => $longitude]);
    }
}
