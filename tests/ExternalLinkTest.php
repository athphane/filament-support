<?php

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Foundation\Auth\User;

it('links individual raw website values without changing their displayed format', function (string $type): void {
    $target = $type::make('website')->formatStateUsing(fn (string $state): string => strtoupper($state))->externalLink();

    if ($target instanceof TextEntry) {
        $target->container(Schema::make());
    }

    expect($target->formatState('example.org'))->toBe('EXAMPLE.ORG')
        ->and($target->getUrl('example.org/path?q=1#item'))->toBe('https://example.org/path?q=1#item')
        ->and($target->getUrl('http://example.org'))->toBe('http://example.org')
        ->and($target->getIcon('example.org'))->toBe(Heroicon::OutlinedArrowTopRightOnSquare)
        ->and($target->getIconPosition())->toBe(IconPosition::After)
        ->and($target->shouldOpenUrlInNewTab())->toBeTrue();

    foreach ([null, '', [], 'bad url', 'javascript:alert(1)', 'data:text/html,hi', 'ftp://example.org', '//example.org', "https://example.org/\n", 'https://example.org@evil.test', 'https://example.org\\evil', 'https://'] as $bad) {
        expect($target->getUrl($bad))->toBeNull()
            ->and($target->getIcon($bad))->toBeNull();
    }
})->with(['entry' => [TextEntry::class], 'column' => [TextColumn::class]]);

it('evaluates optional link targets with Filament context and respects later overrides', function (string $type): void {
    $user = (new User)->forceFill(['website' => 'example.org']);
    $target = $type::make('name')
        ->externalLink(fn ($state, $relatedRecord) => $relatedRecord?->website.'/'.$state)
        ->openUrlInNewTab(false)
        ->icon(Heroicon::Link);

    expect($target->getUrl('team', $user))->toBe('https://example.org/team')
        ->and($target->getIcon('team'))->toBe(Heroicon::Link)
        ->and($target->shouldOpenUrlInNewTab())->toBeFalse()
        ->and($target->externalLink('https://example.org')->getUrl('Name'))->toBe('https://example.org')
        ->and($target->externalLink(fn () => null)->getUrl('example.org'))->toBeNull();
})->with(['entry' => [TextEntry::class], 'column' => [TextColumn::class]]);
