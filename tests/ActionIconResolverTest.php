<?php

use Athphane\FilamentSupport\Enums\ActionAppearance;
use Athphane\FilamentSupport\Enums\ActionIconAlias;
use Athphane\FilamentSupport\Support\ActionIconResolver;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\Heroicon;

beforeEach(function (): void {
    config(['filament-support.actions.enabled' => true]);
});

it('lets native aliases override configuration while tracking replacement on an existing action', function (): void {
    config(['filament-support.actions.icons' => [EditAction::class => 'configured']]);
    $action = EditAction::make();
    expect($action->getIcon())->toBe('configured');
    FilamentIcon::register([
        ActionIconAlias::Edit->value => 'first',
        ActionIconAlias::Save->value => 'save-alias',
        ActionIconAlias::Print->value => 'print-alias',
    ]);
    expect($action->getIcon())->toBe('first')
        ->and(Action::make('save')->submit('save')->livewire(new EditRecord)->getIcon())->toBe('save-alias')
        ->and(Action::make('print')->appearance(ActionAppearance::Print)->getIcon())->toBe('print-alias');
    FilamentIcon::register([ActionIconAlias::Edit->value => 'second']);
    expect($action->getIcon())->toBe('second')
        ->and($action->icon('local')->getIcon())->toBe('local')
        ->and($action->icon(null)->getIcon())->toBeNull();
});

it('lets application defaults win without evaluating dynamic icons early', function (): void {
    $calls = 0;
    Action::configureUsing(function (Action $action) use (&$calls): void {
        $action->icon(function () use (&$calls): string {
            $calls++;

            return 'app';
        });
    });
    $edit = EditAction::make();
    expect($calls)->toBe(0)
        ->and($edit->getIcon())->toBe('app')
        ->and($calls)->toBe(1)
        ->and(ViewAction::make()->getIcon())->toBe('app')
        ->and($edit->icon('custom')->getIcon())->toBe('custom');

    DeleteBulkAction::configureUsing(fn (DeleteBulkAction $action) => $action->icon('app-bulk'));
    expect(DeleteBulkAction::make()->getIcon())->toBe('app-bulk');
});

it('uses separate scopes and invalidates prepared defaults after configuration changes', function (): void {
    $resolver = app(ActionIconResolver::class);
    $first = EditAction::make();
    config(['filament-support.actions.icons' => [EditAction::class => 'new']]);
    expect(app(ActionIconResolver::class))->toBe($resolver)
        ->and(EditAction::make()->getIcon())->toBe('new')
        ->and($first->getIcon())->toBe(Heroicon::OutlinedPencilSquare);
    app()->forgetScopedInstances();
    expect(app(ActionIconResolver::class))->not->toBe($resolver);
});

it('keeps earlier application icons and suppression intact', function (): void {
    $resolver = app(ActionIconResolver::class);
    $action = EditAction::make()->icon('app');
    $resolver->configure($action, []);
    expect($action->getIcon())->toBe('app');
    $action->icon(null);
    $resolver->configure($action, []);
    expect($action->getIcon())->toBeNull();
});

it('resolves the current record on every reuse and clone of an action', function (): void {
    $resolver = app(ActionIconResolver::class);
    $action = Action::make('record')->icon(fn (array $record) => $record['icon']);
    $first = $action->record(['icon' => 'one']);
    $second = (clone $first)->record(['icon' => 'two']);
    expect($resolver->resolveIcon($first))->toBe('one')
        ->and($resolver->resolveIcon($second))->toBe('two')
        ->and($resolver->resolveIcon($first->record(['icon' => 'three'])))->toBe('three');
});
