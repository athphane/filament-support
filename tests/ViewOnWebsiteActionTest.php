<?php

use Athphane\FilamentSupport\Actions\ViewOnWebsiteAction;
use Illuminate\Database\Eloquent\Model;

it('selects only the requested website URL for each record', function (): void {
    $post = new class extends Model {};
    $post->setAttribute('published', true);
    $post->setAttribute('slug', 'article');
    $previewCalls = 0;
    $action = ViewOnWebsiteAction::make()
        ->record($post)
        ->url(fn (Model $record): string => '/posts/'.$record->getAttribute('slug'))
        ->previewUrl(function (Model $record) use (&$previewCalls): string {
            $previewCalls++;

            return 'https://example.org/'.$record->getAttribute('slug').'?signature=abc';
        }, when: fn (Model $record): bool => ! $record->getAttribute('published'));

    expect($action->getName())->toBe('view-on-website')
        ->and($action->getLabel())->toBe('View on Website')
        ->and($action->shouldOpenUrlInNewTab())->toBeTrue()
        ->and($action->getUrl())->toBe('/posts/article')
        ->and($previewCalls)->toBe(0);

    $post->setAttribute('published', false);
    $action->url(fn () => throw new LogicException('Unexpected public link'));

    expect($action->getLabel())->toBe('Preview on Website')
        ->and($action->getUrl())->toBe('https://example.org/article?signature=abc')
        ->and($previewCalls)->toBe(1);
});

it('honors native website action overrides', function (): void {
    $action = ViewOnWebsiteAction::make('visit')->url('/')->label('Visit')->openUrlInNewTab(false);

    expect($action->getLabel())->toBe('Visit')
        ->and($action->getUrl())->toBe('/')
        ->and($action->shouldOpenUrlInNewTab())->toBeFalse();
});

it('does not resolve unauthorized preview links', function (): void {
    $action = ViewOnWebsiteAction::make()->icon(null)->authorize(false)
        ->previewUrl(fn () => throw new LogicException('Unexpected preview'), when: true);

    expect($action->getUrl())->toBeNull()
        ->and($action->isHidden())->toBeTrue()
        ->and(str_contains($action->toHtml(), 'href='))->toBeFalse();
});

it('rejects invalid preview links without falling back to the public page', function (?string $url): void {
    $action = ViewOnWebsiteAction::make()->url('/public')->previewUrl(fn () => $url, when: true);

    expect($action->getUrl())->toBeNull()
        ->and($action->isDisabled())->toBeTrue();
})->with([null, '', 'javascript:alert(1)', '//example.org', '/\\example.org']);

it('renders one signed link per preview without carrying state between records or renders', function (): void {
    $calls = $conditions = 0;
    $post = new class extends Model {};
    $post->setAttribute('published', false);
    $action = ViewOnWebsiteAction::make()->record($post)->icon(null)->url('/public')
        ->previewUrl(function () use (&$calls): string {
            return '/preview?signature='.(++$calls);
        }, when: function (Model $record) use (&$conditions): bool {
            $conditions++;

            return ! $record->getAttribute('published');
        });

    expect($action->toHtml())->toContain('/preview?signature=1', 'Preview on Website')
        ->and($action->toHtml())->toContain('/preview?signature=2')
        ->and($calls)->toBe(2)
        ->and($conditions)->toBe(2);

    $other = (clone $post)->setAttribute('published', true);
    expect($action->record($other)->toHtml())->toContain('/public', 'View on Website')
        ->and($calls)->toBe(2)
        ->and($conditions)->toBe(3);
});

it('renders invalid preview destinations as disabled without a Livewire fallback', function (): void {
    $calls = 0;
    $action = ViewOnWebsiteAction::make()->icon(null)->url('/public')
        ->previewUrl(function () use (&$calls): ?string {
            $calls++;

            return null;
        }, when: true);

    $html = $action->toHtml();

    expect($calls)->toBe(1)
        ->and($html)->toContain('disabled')
        ->and(str_contains($html, 'mountAction'))->toBeFalse()
        ->and(str_contains($html, 'href='))->toBeFalse()
        ->and($action->isDisabled())->toBeTrue();
});
