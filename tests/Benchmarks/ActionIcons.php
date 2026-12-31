<?php

use Athphane\FilamentSupport\Modifiers\FilamentActions;
use Athphane\FilamentSupport\Modifiers\FilamentTables;
use Athphane\FilamentSupport\Support\ActionIconResolver;
use Baseline\Athphane\FilamentSupport\Modifiers\FilamentActions as ReleasedActions;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use BladeUI\Icons\IconsManifest;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ActionsServiceProvider;
use Filament\Actions\EditAction;
use Filament\Support\Components\ComponentManager;
use Filament\Support\Components\Contracts\ScopedComponentManager;
use Filament\Support\Icons\Heroicon;
use Filament\Support\SupportServiceProvider;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Livewire\LivewireServiceProvider;

it('compares v1.8.0 action icons with lazy and cached resolution', function (): void {
    $directory = __DIR__.'/../../build/benchmark';
    foreach (['ActionDefaults', 'FormActionDefaults', 'ModalActionDefaults', 'StandardActionDefaults', 'ActionAppearance', 'FilamentActions'] as $name) {
        require_once "{$directory}/{$name}.php";
    }

    // Testbench has already resolved the view factory when the icon providers boot.
    app()->instance(IconsManifest::class, new IconsManifest(new Filesystem, "{$directory}/icons.php", app(Factory::class)));
    foreach ([LivewireServiceProvider::class, BladeIconsServiceProvider::class, BladeHeroiconsServiceProvider::class, SupportServiceProvider::class, ActionsServiceProvider::class] as $provider) {
        app()->register($provider);
    }

    config(['filament-support.actions' => ['enabled' => true]]);
    $variants = [];
    foreach (['v1.8.0', 'lazy', 'cached'] as $variant) {
        $manager = new ComponentManager;
        $resolver = new ActionIconResolver(cache: $variant === 'cached');
        $activate = static function () use ($manager, $resolver): void {
            app()->instance(ScopedComponentManager::class, $manager);
            app()->instance(ActionIconResolver::class, $resolver);
        };
        $activate();
        expect(ComponentManager::resolve())->toBe($manager);
        FilamentTables::call();
        if ($variant === 'v1.8.0') {
            ReleasedActions::call();
        } else {
            FilamentActions::call();
        }
        $variants[$variant] = $activate;
    }

    $calls = 0;
    $unusedIcon = static function () use (&$calls): Heroicon {
        $calls++;
        DB::select('select 1');

        return Heroicon::OutlinedPencilSquare;
    };

    // Repeated resolution on an already configured action isolates the resolver cost.
    $edit = null;
    $cases = [
        'resolve' => static function () use (&$edit): mixed {
            return $edit->getIcon();
        },
        'make' => static fn () => EditAction::make(),
        'edit' => static fn () => EditAction::make()->label('Edit')->url('/edit')->button()->toHtml(),
        'print' => static fn () => Action::make('print')->icon(Heroicon::OutlinedPrinter)->label('Print')->url('/print')->toHtml(),
        'footer' => static function (): array {
            $action = Action::make('archive')->icon(Heroicon::OutlinedArchiveBox);

            return [$action->getModalSubmitAction()->getIcon(), $action->getModalCancelAction()->getIcon()];
        },
        'unused_fallback' => static function () use ($unusedIcon): mixed {
            $action = Action::make('archive')->icon(Heroicon::OutlinedArchiveBox)->groupedIcon($unusedIcon);

            return ActionGroup::make([$action])->getActions()[0]->getModalSubmitAction()->getIcon();
        },
    ];

    $iterations = 100;
    $warmups = 3;
    $rounds = 21;
    $results = [];
    foreach ($cases as $case => $run) {
        $expected = null;
        foreach ($variants as $variant => $activate) {
            $activate();
            $edit = EditAction::make();
            $calls = 0;
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                for ($i = 0; $i < $iterations; $i++) {
                    $output = $run();
                }
                $queries = count(DB::getQueryLog());
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }

            $output = $output instanceof Action ? $output->getIcon() : $output;
            $expected ??= $output;
            expect($output)->toBe($expected)->not->toBeNull();
            if (is_string($output)) {
                expect($output)->toContain('<svg');
            }

            $count = $case === 'unused_fallback' && $variant === 'v1.8.0' ? $iterations : 0;
            expect($calls)->toBe($count)->and($queries)->toBe($count);
            $results[$case][$variant] = ['queries' => $queries, 'fallback_calls' => $calls];
        }

        for ($round = 0; $round < $warmups + $rounds; $round++) {
            foreach ($variants as $variant => $activate) {
                $activate();
                $edit = EditAction::make();
                gc_collect_cycles();
                memory_reset_peak_usage();
                $before = memory_get_usage();
                $start = hrtime(true);
                for ($i = 0; $i < $iterations; $i++) {
                    $run();
                }
                $ms = (hrtime(true) - $start) / 1e6;
                $peak = memory_get_peak_usage() - $before;
                if ($round >= $warmups) {
                    $results[$case][$variant]['ms'][] = $ms;
                    $results[$case][$variant]['peak_bytes'][] = $peak;
                }
            }
            $first = array_key_first($variants);
            $activate = array_shift($variants);
            $variants[$first] = $activate;
        }
        foreach ($variants as $variant => $activate) {
            foreach (['ms', 'peak_bytes'] as $metric) {
                $results[$case][$variant]['median_'.$metric] = collect($results[$case][$variant][$metric])->median();
            }
        }
    }

    file_put_contents("{$directory}/action-icons.json", json_encode(compact('iterations', 'warmups', 'rounds', 'results'), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
});
