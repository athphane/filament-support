<?php

namespace Athphane\FilamentSupport\Support\SavedViews;

use Illuminate\Database\Eloquent\Model;

/** @property array<string, mixed> $state */
class SavedView extends Model
{
    protected $table = 'filament_saved_views';

    protected $fillable = ['user_id', 'resource', 'name', 'state'];

    protected function casts(): array
    {
        return ['state' => 'array'];
    }
}
