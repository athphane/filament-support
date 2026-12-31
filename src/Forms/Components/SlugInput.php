<?php

namespace Athphane\FilamentSupport\Forms\Components;

use Closure;
use Filament\Forms\Components\TextInput;

/** A slug destination for hasSlugField(), with optional record-aware uniqueness. */
class SlugInput extends TextInput
{
    public static function getDefaultName(): string
    {
        return 'slug';
    }

    /** Validate against the form model and field name unless explicitly overridden. */
    public function uniqueRecord(
        string|Closure|null $table = null,
        string|Closure|null $column = null,
        ?Closure $modifyRuleUsing = null,
    ): static {
        return $this->unique(
            table: $table,
            column: $column,
            ignoreRecord: true,
            modifyRuleUsing: $modifyRuleUsing,
        );
    }
}
