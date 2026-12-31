<?php

use Athphane\FilamentSupport\Ide;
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

it('keeps native methods and macro chains available on optional IDE components', function (): void {
    $title = Ide\TextInput::make('title');
    $notes = Ide\Textarea::make('notes');
    $status = Ide\Select::make('status');
    $entry = Ide\TextEntry::make('status');
    $tab = Ide\Tab::make('draft');
    $column = Ide\TextColumn::make('title');
    $sum = Ide\Sum::make();

    expect($title->required()->helper('Title')->autofocusOnCreate()->hasSlugField()->email())->toBe($title)
        ->and($notes->helper('Notes')->autofocusOnCreate()->rows(3))->toBe($notes)
        ->and($status->helper('State')->enumSelect(MacroSupportOption::class)->searchable())->toBe($status)
        ->and($entry->enum()->badge())->toBe($entry)
        ->and($tab->iconStart()->iconEnd())->toBe($tab)
        ->and($column->hiddenOnRelationManager(RelationManager::class)->badge())->toBe($column)
        ->and($sum->defaultMoney()->label('Total'))->toBe($sum);
});

it('declares IDE methods that match the PHPStan macro signatures', function (): void {
    $stubs = file_get_contents(__DIR__.'/../stubs/FilamentMacros.stub');
    $declared = [];

    foreach ([Ide\Action::class, Ide\Select::class, Ide\Sum::class, Ide\Tab::class, Ide\TextColumn::class, Ide\TextEntry::class, Ide\TextInput::class, Ide\Textarea::class] as $component) {
        preg_match_all('/@method \$this (\w+)\([^)]*\)/', (string) (new ReflectionClass($component))->getDocComment(), $matches);

        expect($matches[0])->not->toBeEmpty();

        foreach ($matches[1] as $method) {
            expect($component::hasMacro($method))->toBeTrue();
        }

        $declared = array_merge($declared, $matches[0]);
    }

    preg_match_all('/@method \$this \w+\([^)]*\)/', (string) $stubs, $expected);

    expect(array_values(array_unique($declared)))->toEqualCanonicalizing(array_values(array_unique($expected[0])));
});
