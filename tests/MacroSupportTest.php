<?php

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;

enum MacroSupportOption: string
{
    case Draft = 'draft';

    /** @return array<string, string> */
    public static function formOptions(): array
    {
        return ['draft' => 'Draft'];
    }
}

it('keeps fluent macro chains available on their concrete Filament types', function (): void {
    $title = TextInput::make('title');
    $notes = Textarea::make('notes');
    $status = Select::make('status');
    $entry = TextEntry::make('status');
    $tab = Tab::make('draft');
    $column = TextColumn::make('title');
    $sum = Sum::make();

    expect($title->helper('Title')->autofocusOnCreate()->hasSlugField()->email())->toBe($title)
        ->and($notes->autofocusOnCreate()->rows(3))->toBe($notes)
        ->and($status->enumSelect(MacroSupportOption::class, 'draft')->searchable())->toBe($status)
        ->and($entry->enum()->badge())->toBe($entry)
        ->and($tab->iconStart()->iconEnd())->toBe($tab)
        ->and($column->hiddenOnRelationManager(RelationManager::class)->badge())->toBe($column)
        ->and($sum->defaultMoney()->label('Total'))->toBe($sum);
});
