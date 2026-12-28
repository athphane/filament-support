<?php

namespace Athphane\FilamentSupport\Support\Charts;

use Closure;
use Illuminate\Contracts\Support\Arrayable;

/** Build a single Chart.js dataset from an ordered sequence of label/count pairs. */
final class ChartData implements Arrayable
{
    private array $labels = [];

    private array $values = [];

    private string $label = '';

    private ?Closure $formatLabel = null;

    private array $backgroundColors = [];

    private array $borderColors = [];

    private function __construct() {}

    /** @param iterable<array-key, int|float> $counts */
    public static function fromCounts(iterable $counts): self
    {
        $chart = new self;

        foreach ($counts as $key => $value) {
            $chart->labels[] = $key;
            $chart->values[] = $value;
        }

        return $chart;
    }

    /** Set the dataset name displayed in the legend. */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /** @param Closure(int|string): (string|\Stringable) $formatter */
    public function formatLabelsUsing(Closure $formatter): self
    {
        $this->formatLabel = $formatter;

        return $this;
    }

    /**
     * Cycle each supplied palette independently. Empty lists leave Chart.js defaults intact.
     *
     * @param  array<array-key, string>  $backgroundColors
     * @param  array<array-key, string>  $borderColors
     */
    public function palette(array $backgroundColors, array $borderColors = []): self
    {
        $this->backgroundColors = array_values($backgroundColors);
        $this->borderColors = array_values($borderColors);

        return $this;
    }

    /** Return the data expected by a Filament chart widget. */
    public function toArray(): array
    {
        $labels = $this->labels;
        if ($this->formatLabel !== null) {
            $labels = array_map(fn ($label): string => (string) ($this->formatLabel)($label), $labels);
        }

        $dataset = ['label' => $this->label, 'data' => $this->values];

        foreach (['backgroundColor' => $this->backgroundColors, 'borderColor' => $this->borderColors] as $key => $colors) {
            if ($colors !== []) {
                $dataset[$key] = array_map(static fn (int $index): string => $colors[$index % count($colors)], array_keys($labels));
            }
        }

        if ($this->borderColors !== []) {
            $dataset['borderWidth'] = 1;
        }

        return ['labels' => $labels, 'datasets' => [$dataset]];
    }
}
