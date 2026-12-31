<?php

namespace Athphane\FilamentSupport\Enums;

use Filament\Support\Icons\Heroicon;

/** Explicit icon choices for custom actions, independent of their names and handlers. */
enum ActionAppearance
{
    case Download;
    case OpenExternal;
    case Print;
    case SendEmail;
    case Refresh;
    case Archive;
    case Revoke;
    case Preview;

    public function icon(): Heroicon
    {
        return match ($this) {
            self::Download => Heroicon::OutlinedArrowDownTray,
            self::OpenExternal => Heroicon::OutlinedArrowTopRightOnSquare,
            self::Print => Heroicon::OutlinedPrinter,
            self::SendEmail => Heroicon::OutlinedEnvelope,
            self::Refresh => Heroicon::OutlinedArrowPath,
            self::Archive => Heroicon::OutlinedArchiveBox,
            self::Revoke => Heroicon::OutlinedNoSymbol,
            self::Preview => Heroicon::OutlinedEye,
        };
    }
}
