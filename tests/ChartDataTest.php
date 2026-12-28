<?php

use Athphane\FilamentSupport\Support\Charts\ChartData;

it('reads a chart source once and keeps each value paired with its label', function (): void {
    $counts = (static function (): Generator {
        yield 'mobile' => 8;
        yield 'tablet' => 0;
        yield 'desktop' => 2;
    })();

    $chart = ChartData::fromCounts($counts)
        ->label('Devices')
        ->formatLabelsUsing(fn (string $key) => str($key)->title())
        ->palette(['blue', 'green'], ['black']);

    $data = $chart->toArray();
    expect($data['labels'])->toBe(['Mobile', 'Tablet', 'Desktop'])
        ->and($data['datasets'][0])->toBe([
            'label' => 'Devices',
            'data' => [8, 0, 2],
            'backgroundColor' => ['blue', 'green', 'blue'],
            'borderColor' => ['black', 'black', 'black'],
            'borderWidth' => 1,
        ])
        ->and($chart->toArray())->toBe($data);
});

it('handles empty counts and leaves native colors alone without a palette', function (): void {
    expect(ChartData::fromCounts(collect())->label('Visits')->toArray())->toBe([
        'labels' => [],
        'datasets' => [['label' => 'Visits', 'data' => []]],
    ]);
});
