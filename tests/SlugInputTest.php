<?php

namespace Athphane\FilamentSupport\Tests;

use Athphane\FilamentSupport\Forms\Components\SlugInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SlugInputRecord extends Model
{
    protected $primaryKey = 'record_id';
}

it('defaults to slug without forcing required or unique validation', function (): void {
    $field = SlugInput::make()->model(SlugInputRecord::class);

    expect($field->getName())->toBe('slug')
        ->and($field->isRequired())->toBeFalse()
        ->and(Validator::make(['slug' => 'example'], ['slug' => $field->getValidationRules()])->passes())->toBeTrue();
});

it('rejects duplicates while permitting the original slug on edit', function (): void {
    Schema::create('slug_input_records', function (Blueprint $table): void {
        $table->id('record_id');
        $table->string('slug');
    });

    SlugInputRecord::query()->insert([['slug' => 'first'], ['slug' => 'second']]);
    $record = SlugInputRecord::query()->firstOrFail();
    $create = SlugInput::make()->model(SlugInputRecord::class)->required()->uniqueRecord();
    $edit = SlugInput::make('permalink')->model($record)->uniqueRecord(column: 'slug');

    expect(Validator::make(['slug' => $create->mutateStateForValidation(' first ')], ['slug' => $create->getValidationRules()])->fails())->toBeTrue()
        ->and(Validator::make(['permalink' => $edit->mutateStateForValidation(' first ')], ['permalink' => $edit->getValidationRules()])->passes())->toBeTrue()
        ->and(Validator::make(['permalink' => $edit->mutateStateForValidation(' second ')], ['permalink' => $edit->getValidationRules()])->fails())->toBeTrue()
        ->and(Validator::make(['slug' => 'first'], ['slug' => $create->getValidationRules()])->fails())->toBeTrue()
        ->and(Validator::make(['slug' => 'new'], ['slug' => $create->getValidationRules()])->passes())->toBeTrue()
        ->and(Validator::make(['permalink' => 'first'], ['permalink' => $edit->getValidationRules()])->passes())->toBeTrue()
        ->and(Validator::make(['permalink' => 'second'], ['permalink' => $edit->getValidationRules()])->fails())->toBeTrue();
});
