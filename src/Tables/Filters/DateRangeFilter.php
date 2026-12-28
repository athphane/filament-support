<?php

namespace Athphane\FilamentSupport\Tables\Filters;

use DateTimeImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DateRangeFilter extends Filter
{
    /** @var array<string, string>|null */
    protected ?array $dateColumns = null;

    /**
     * Offer a choice of date columns instead of filtering on the filter name.
     *
     * @param  array<string, string>  $columns  Column names mapped to labels.
     */
    public function dateColumns(array $columns): static
    {
        $this->dateColumns = $columns;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->form(function (): array {
            $fields = [];

            if ($this->dateColumns !== null) {
                $fields[] = Select::make('date_filter')->label(__('Date field'))->options($this->dateColumns);
            }

            $fields[] = DatePicker::make('date_from')->label(__('Date from'));
            $fields[] = DatePicker::make('date_until')->label(__('Date until'));

            return $fields;
        });

        $this->query(function (Builder $query, array $data): void {
            foreach ($this->bounds($data) as $field => $date) {
                $query->whereDate($this->column($data), $field === 'date_from' ? '>=' : '<=', $date);
            }
        });

        $this->indicateUsing(function (array $data): array {
            $indicators = [];

            foreach ($this->bounds($data) as $field => $date) {
                $indicators[$field] = __($field === 'date_from' ? ':column from :date' : ':column until :date', [
                    'column' => $this->dateColumns[$this->column($data)] ?? $this->getLabel(),
                    'date' => Carbon::parse($date)->toFormattedDateString(),
                ]);
            }

            return $indicators;
        });
    }

    private function column(array $data): ?string
    {
        if ($this->dateColumns === null) {
            return $this->getName();
        }

        $column = $data['date_filter'] ?? null;

        return is_string($column) && isset($this->dateColumns[$column]) ? $column : null;
    }

    /** @return array<string, string> */
    private function bounds(array $data): array
    {
        if ($this->column($data) === null) {
            return [];
        }

        $bounds = [];

        foreach (['date_from', 'date_until'] as $field) {
            $date = $data[$field] ?? null;

            if (! is_string($date) || str_contains($date, "\0")) {
                continue;
            }

            // Non-native Filament pickers may hydrate the time alongside the date.
            $format = strlen($date) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
            $parsed = DateTimeImmutable::createFromFormat('!'.$format, $date);
            if ($parsed && $parsed->format($format) === $date) {
                $bounds[$field] = $parsed->format('Y-m-d');
            }
        }

        return $bounds;
    }
}
