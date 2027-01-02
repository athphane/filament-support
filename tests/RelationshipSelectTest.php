<?php

namespace Athphane\FilamentSupport\Tests;

use Athphane\FilamentSupport\Forms\Components\RelationshipSelect;
use Athphane\FilamentSupport\Tables\Filters\RelationshipSelectFilter;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema as FormSchema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class SelectCompany extends Model {}

class SelectProject extends Model
{
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(SelectCompany::class, 'project_companies');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(SelectCompany::class);
    }
}

it('uses the same relationship constraints for preloading and search', function (): void {
    Schema::create('select_companies', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->boolean('active');
    });
    SelectCompany::query()->insert([
        ['id' => 1, 'name' => 'Example A', 'active' => true],
        ['id' => 2, 'name' => 'Example B', 'active' => false],
        ['id' => 3, 'name' => 'Other', 'active' => true],
    ]);

    $field = RelationshipSelect::make('company_id')
        ->container(FormSchema::make())
        ->model(SelectProject::class)
        ->relationship('company', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->where('active', true));

    expect($field->isSearchable())->toBeTrue()
        ->and($field->isPreloaded())->toBeTrue()
        ->and($field->getOptions())->toBe([1 => 'Example A', 3 => 'Other'])
        ->and($field->getSearchResults('Example'))->toBe([1 => 'Example A']);

    $field->preload(false);

    expect($field->getOptionsFromRelationship())->toBeNull()
        ->and($field->getSearchResults('Example'))->toBe([1 => 'Example A']);
});

it('persists a multiple relationship using the native schema lifecycle', function (): void {
    Schema::create('select_companies', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
    });
    Schema::create('project_companies', function (Blueprint $table): void {
        $table->integer('select_project_id');
        $table->integer('select_company_id');
    });
    SelectCompany::query()->insert([['id' => 1, 'name' => 'One'], ['id' => 2, 'name' => 'Two']]);
    $record = (new SelectProject)->newFromBuilder(['id' => 42]);
    $record->companies()->attach(1);
    $livewire = new class extends Component implements HasSchemas
    {
        use InteractsWithSchemas;

        public array $data = [];
    };
    $schema = FormSchema::make($livewire)->model($record)->statePath('data')->components([
        RelationshipSelect::make('companies')->multiple()->relationship('companies', 'name'),
    ]);
    $schema->fill([]);
    expect($livewire->data['companies'])->toEqual([1]);
    $livewire->data['companies'] = [2];
    $schema->saveRelationships();

    expect($record->companies()->pluck('select_companies.id')->all())->toBe([2]);
});

it('preserves native multiple selections and search column overrides', function (): void {
    $field = RelationshipSelect::make('categories')->multiple()->searchable(['title', 'code']);

    expect($field->isMultiple())->toBeTrue()
        ->and($field->getSearchColumns())->toBe(['title', 'code'])
        ->and($field->preload(false)->isPreloaded())->toBeFalse();
});

it('scopes preloaded relationship filters and supports native multiple and remote search', function (): void {
    Schema::create('select_companies', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->boolean('active');
    });
    SelectCompany::query()->insert([
        ['name' => 'Example A', 'active' => true],
        ['name' => 'Example B', 'active' => false],
    ]);

    $table = Table::make(new ListRecords)
        ->query(SelectProject::query());
    $filter = RelationshipSelectFilter::make('company')
        ->table($table)
        ->relationship('company', 'name', fn (Builder $query): Builder => $query->where('active', true));
    $field = $filter->getFormField()->container(FormSchema::make())->model(SelectProject::class);
    expect($field->isSearchable())->toBeTrue()
        ->and($field->isPreloaded())->toBeTrue()
        ->and($field->getOptions())->toBe([1 => 'Example A']);

    $remote = $filter->multiple()->preload(false)->getFormField()->container(FormSchema::make())->model(SelectProject::class);
    expect($remote->isMultiple())->toBeTrue()
        ->and($remote->isPreloaded())->toBeFalse()
        ->and($remote->getSearchResults('Example'))->toBe([1 => 'Example A']);
});
