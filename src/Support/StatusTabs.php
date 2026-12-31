<?php

namespace Athphane\FilamentSupport\Support;

use BackedEnum;
use Closure;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Build Filament list tabs from a backed enum in declaration order. */
final class StatusTabs
{
    private string $column = 'status';

    private bool $withAll = true;

    private bool $badgeColors = false;

    private ?Closure $countsUsing = null;

    /** @var list<BackedEnum>|null */
    private ?array $only = null;

    /** @var list<BackedEnum> */
    private array $except = [];

    /** @param class-string<BackedEnum> $enum */
    private function __construct(private readonly string $enum) {}

    /** @param class-string<BackedEnum> $enum */
    public static function for(string $enum): self
    {
        if (! is_subclass_of($enum, BackedEnum::class)) {
            throw new InvalidArgumentException('Status tabs require a backed enum.');
        }

        return new self($enum);
    }

    /** Set the status column used for filtering and counting. */
    public function column(string $column): self
    {
        $this->column = $column;

        return $this;
    }

    /** Include an unfiltered, unbadged All tab. */
    public function withAll(bool $condition = true): self
    {
        $this->withAll = $condition;

        return $this;
    }

    /** Use enum colors for badges when available. */
    public function badgeColors(bool $condition = true): self
    {
        $this->badgeColors = $condition;

        return $this;
    }

    /** @param list<BackedEnum> $cases */
    public function only(array $cases): self
    {
        $this->only = $cases;

        return $this;
    }

    /** @param list<BackedEnum> $cases */
    public function except(array $cases): self
    {
        $this->except = $cases;

        return $this;
    }

    /**
     * Supply a scoped, unpaginated query for badge counts.
     *
     * @param  Closure(): Builder  $query
     */
    public function countsUsing(Closure $query): self
    {
        $this->countsUsing = $query;

        return $this;
    }

    /** @return array<int|string, Tab> */
    public function get(): array
    {
        $tabs = $this->withAll ? ['all' => Tab::make(__('All'))] : [];
        $column = $this->column;
        $counts = $this->countsUsing ? self::badgeResolver($this->countsUsing, $column) : null;

        foreach ($this->enum::cases() as $case) {
            if (($this->only !== null && ! in_array($case, $this->only, true)) || in_array($case, $this->except, true)) {
                continue;
            }

            $value = $case->value;
            if (blank($value) || isset($tabs[$value])) {
                throw new InvalidArgumentException("Status tab key [{$value}] is empty or already in use.");
            }

            $label = $case instanceof HasLabel ? $case->getLabel() : null;
            $tab = Tab::make($label ?? Str::headline($case->name))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where($query->qualifyColumn($column), $value));

            if ($case instanceof HasIcon) {
                $tab->icon($case->getIcon());
            }

            if ($this->badgeColors && $case instanceof HasColor) {
                $tab->badgeColor($case->getColor());
            }

            if ($counts !== null) {
                $tab->badge(static fn (): int => $counts($value));
            }

            $tabs[$value] = $tab;
        }

        return $tabs;
    }

    /** Share one lazy aggregate within this tab set only. */
    private static function badgeResolver(Closure $source, string $column): Closure
    {
        return static function (int|string $value) use ($source, $column): int {
            static $counts = null;

            if ($counts === null) {
                $query = clone $source();
                $field = $query->qualifyColumn($column);
                $counts = $query->toBase()
                    ->reorder()
                    ->select($field.' as status_value')
                    ->selectRaw('COUNT(*) as status_total')
                    ->groupBy($field)
                    ->pluck('status_total', 'status_value');
            }

            return (int) $counts->get($value, 0);
        };
    }
}
