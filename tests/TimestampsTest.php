<?php

use Athphane\FilamentSupport\Infolists\Components\Timestamps;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Auth\User;
use Livewire\Component;
use Livewire\LivewireServiceProvider;
use PHPUnit\Framework\Assert;

function timestampTestSchema(): Schema
{
    app()->register(LivewireServiceProvider::class);

    return Schema::make(new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;
    });
}

/** @return array{TextEntry, TextEntry} */
function timestampTestEntries(Schema $schema): array
{
    [$created, $updated] = $schema->getComponents()[0]->getChildComponents();
    Assert::assertInstanceOf(TextEntry::class, $created);
    Assert::assertInstanceOf(TextEntry::class, $updated);

    return [$created, $updated];
}

it('shows native date time entries and optionally hides them on create', function (): void {
    $schema = timestampTestSchema()->operation('create')->components([Timestamps::make(), Timestamps::make()->hiddenOnCreate()]);

    expect($schema->getComponents())->toHaveCount(1);

    [$created, $updated] = timestampTestEntries($schema);
    expect($created->getName())->toBe('created_at')
        ->and($updated->getName())->toBe('updated_at')
        ->and($created->getLabel())->toBe('Created')
        ->and($updated->getLabel())->toBe('Updated')
        ->and($created->isDateTime())->toBeTrue()
        ->and($updated->isDateTime())->toBeTrue();
});

it('reads relative timestamps and handles missing values on edit', function (): void {
    $schema = timestampTestSchema()->operation('edit')->model((new User)->forceFill(['created_at' => now()->subDays(2)]))
        ->components([Timestamps::make()->since()->hiddenOnCreate()]);

    [$created, $updated] = timestampTestEntries($schema);
    expect($created->formatState($created->getState()))->toBe('2 days ago')
        ->and($updated->getState())->toBeNull();
});

it('supports custom attributes, labels and absolute formats', function (): void {
    $schema = timestampTestSchema()->operation('view')->model((new User)->forceFill(['added' => '2026-01-01', 'changed' => '2026-01-02']))
        ->components([Timestamps::make()->attributes('added', 'changed')->labels('Added', 'Changed')->dateTime('Y-m-d')]);

    [$created, $updated] = timestampTestEntries($schema);
    expect($created->getLabel())->toBe('Added')
        ->and($updated->getLabel())->toBe('Changed')
        ->and($created->formatState($created->getState()))->toBe('2026-01-01')
        ->and($updated->formatState($updated->getState()))->toBe('2026-01-02');
});

it('keeps placeholders and entry configuration attached to the right timestamp when reordered', function (): void {
    $schema = timestampTestSchema()->operation('edit')->model(new User)->components([
        Timestamps::make()->since()->labels('Added', 'Changed')->updatedFirst()
            ->placeholder(fn (TextEntry $component): string => 'Missing '.$component->getName())
            ->createdUsing(fn (TextEntry $entry) => $entry->placeholder('Unknown'))
            ->updatedUsing(fn (TextEntry $entry) => $entry->label('Last change')),
    ]);

    [$updated, $created] = timestampTestEntries($schema);
    expect($updated->getName())->toBe('updated_at')
        ->and($updated->getLabel())->toBe('Last change')
        ->and($updated->getPlaceholder())->toBe('Missing updated_at')
        ->and($created->getName())->toBe('created_at')
        ->and($created->getLabel())->toBe('Added')
        ->and($created->getPlaceholder())->toBe('Unknown')
        ->and($created->getState())->toBeNull();
});

it('escapes placeholder text and keeps the default empty when no placeholder is given', function (): void {
    $schema = timestampTestSchema()->operation('edit')->model(new User)->components([
        Timestamps::make()->placeholder('<missing>'),
    ]);
    [$created, $updated] = timestampTestEntries($schema);
    expect($created->toHtml())->toContain('&lt;missing&gt;')
        ->and($updated->toHtml())->toContain('&lt;missing&gt;');

    $plain = timestampTestSchema()->components([Timestamps::make()]);
    [$entry] = timestampTestEntries($plain);
    expect($entry->getPlaceholder())->toBeNull();
});

it('resolves a group placeholder against the creation entry even when reordered', function (): void {
    $timestamps = Timestamps::make()->attributes('added', 'changed')->updatedFirst()
        ->placeholder(fn (TextEntry $component): string => 'Missing '.$component->getName());

    expect($timestamps->getPlaceholder())->toBe('Missing added');
    $schema = timestampTestSchema()->model(new User)->components([$timestamps]);
    [$updated, $created] = timestampTestEntries($schema);

    expect($timestamps->getPlaceholder())->toBe('Missing added')
        ->and($created->getPlaceholder())->toBe('Missing added')
        ->and($updated->getPlaceholder())->toBe('Missing changed');
});
