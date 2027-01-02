<?php

namespace Athphane\FilamentSupport\Infolists\Components;

use Athphane\FilamentSupport\Support\ResourceUrlResolver;
use Athphane\FilamentSupport\Support\SafeUrl;
use Closure;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Show an activity's polymorphic relation and its stored type and ID, even after deletion. */
class ActivityRelationSection extends Section
{
    protected ?Closure $recordLabel = null;

    protected ?Closure $logsUrl = null;

    protected function setUp(): void
    {
        parent::setUp();

        $relation = $this->heading;
        if (! is_string($relation) || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $relation)) {
            throw new InvalidArgumentException('Pass a relation name to ActivityRelationSection::make().');
        }

        $this->label(Str::headline($relation))
            ->heading(static fn (self $component) => $component->getLabel())
            ->columns(2)
            ->schema(static function (self $component) use ($relation): array {
                $label = $component->recordLabel;

                return [
                    TextEntry::make($relation.'_label')
                        ->label(__('Name'))
                        ->columnSpanFull()
                        ->placeholder(__('N/A'))
                        ->state(static function (?Model $record) use ($relation, $label) {
                            $related = self::related($record, $relation);
                            if (! $related) {
                                return null;
                            }

                            return $label ? $label($related, $record) : ($related->logging_name ?? $related->name ?? null);
                        })
                        ->url(static fn (?Model $record): ?string => ResourceUrlResolver::for(self::related($record, $relation))->view()->resolve())
                        ->openUrlInNewTab()
                        ->icon(static fn (TextEntry $component) => $component->getUrl() ? Heroicon::OutlinedLink : null)
                        ->iconPosition(IconPosition::After),
                    TextEntry::make($relation.'_type')->label(__('Type'))->placeholder(__('N/A')),
                    TextEntry::make($relation.'_id')->label(__('ID'))->placeholder(__('N/A')),
                ];
            })
            ->headerActions([
                static function (self $component, ?Model $record) use ($relation): ?Action {
                    if (! $component->logsUrl || ! ($related = self::related($record, $relation))) {
                        return null;
                    }

                    $url = SafeUrl::resolve(($component->logsUrl)($related, $record));
                    if ($url === null) {
                        return null;
                    }

                    return Action::make('view_logs_of_'.$relation)
                        ->label(__('More Logs'))
                        ->size(Size::ExtraSmall)
                        ->icon(Heroicon::ArrowLongRight)
                        ->url($url);
                },
            ]);
    }

    /** @param Closure(Model, Model): ?string $callback Receives the related model and the activity. */
    public function recordLabelUsing(Closure $callback): static
    {
        $this->recordLabel = $callback;

        return $this;
    }

    /** @param Closure(Model, Model): ?string $callback Return an authorized log URL or null to omit the action. */
    public function logsUrlUsing(Closure $callback): static
    {
        $this->logsUrl = $callback;

        return $this;
    }

    private static function related(?Model $record, string $relation): ?Model
    {
        $related = $record->{$relation} ?? null;

        return $related instanceof Model ? $related : null;
    }
}
