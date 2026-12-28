<?php

use Athphane\FilamentSupport\Enums\PublishStatuses;
use Athphane\FilamentSupport\Forms\Components\PublishStatusSelect;
use Athphane\FilamentSupport\Forms\Components\PublishStatusToggleButtons;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\LivewireServiceProvider;

enum ArticleStatus: string implements HasLabel
{
    case Writing = 'writing';
    case Review = 'review';
    case Live = 'live';

    public function getLabel(): string
    {
        return 'Article '.$this->name;
    }
}

it('retains publish policy defaults and supports application statuses', function (bool $allowed): void {
    auth()->setUser(new User);
    Gate::define('publish', fn (User $user, string $model): bool => $model === User::class && $allowed);

    $select = PublishStatusSelect::make('status')->model(User::class);
    expect($select->getDefaultState())->toBe($allowed ? PublishStatuses::PUBLISHED : PublishStatuses::DRAFT)
        ->and($select->isRequired())->toBeTrue();

    $buttons = PublishStatusToggleButtons::make('status')->model(User::class);
    expect($buttons->getDefaultState())->toBe(PublishStatuses::DRAFT)
        ->and($buttons->isInline())->toBeTrue()
        ->and($buttons->isRequired())->toBeTrue();

    foreach ([$select, $buttons->defaultUsingPublishPolicy()] as $field) {
        $field->statuses(ArticleStatus::Writing, ArticleStatus::Live);
        expect($field->getOptions())->toBe(['writing' => 'Article Writing', 'review' => 'Article Review', 'live' => 'Article Live'])
            ->and($field->getDefaultState())->toBe($allowed ? ArticleStatus::Live : ArticleStatus::Writing)
            ->and($field->default(ArticleStatus::Review)->getDefaultState())->toBe(ArticleStatus::Review);
    }
})->with([true, false]);

it('uses the configured draft case and rejects mixed status enums', function (): void {
    $field = PublishStatusToggleButtons::make('status')->statuses(ArticleStatus::Writing, ArticleStatus::Live);
    expect($field->getDefaultState())->toBe(ArticleStatus::Writing)
        ->and(fn () => $field->statuses(ArticleStatus::Writing, PublishStatuses::PUBLISHED))->toThrow(InvalidArgumentException::class);
});

it('retains an existing publication status on edit', function (string $component): void {
    app()->register(LivewireServiceProvider::class);
    $livewire = new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;

        public array $data = [];
    };
    $form = Schema::make($livewire)->operation('edit')->model(new User)->statePath('data')->components([
        $component::make('status')->statuses(ArticleStatus::Writing, ArticleStatus::Live),
    ]);

    $form->fill(['status' => 'review']);
    expect($form->getComponents()[0]->getState())->toBe(ArticleStatus::Review);
})->with(['select' => [PublishStatusSelect::class], 'buttons' => [PublishStatusToggleButtons::class]]);
