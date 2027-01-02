<?php

use Filament\Panel;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\HtmlString;

class MultiInfoRecord extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata' => 'array'];

    public function details(string $key): string
    {
        return $key;
    }

    public function getDisplayAttribute(): array
    {
        return ['name' => 'Display name'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}

class MultiInfoResource extends Resource
{
    protected static ?string $model = MultiInfoRecord::class;

    public static function getNavigationIcon(): HtmlString
    {
        return new HtmlString('<svg aria-hidden="true"></svg>');
    }

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return 'clients';
    }

    public static function canAccess(): bool
    {
        return true;
    }

    public static function hasPage(string $page): bool
    {
        return $page === 'edit';
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) $record->getAttribute('editable');
    }
}

class MultiInfoCustomKeyResource extends MultiInfoResource
{
    public static function getRecordRouteKeyName(): ?string
    {
        return 'code';
    }
}

class MultiInfoViewResource extends MultiInfoCustomKeyResource
{
    public static function hasPage(string $page): bool
    {
        return in_array($page, ['view', 'edit'], true);
    }

    public static function canView(Model $record): bool
    {
        return (bool) $record->getAttribute('viewable');
    }
}
