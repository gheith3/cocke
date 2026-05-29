<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;

enum AlertSeverity: string implements HasLabel, HasColor, HasIcon
{
    case Info     = 'info';
    case Warn     = 'warn';
    case Error    = 'error';
    case Critical = 'critical';

    public function getLabel(): string
    {
        return match ($this) {
            self::Info     => 'Info',
            self::Warn     => 'Warning',
            self::Error    => 'Error',
            self::Critical => 'Critical',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Info     => 'info',
            self::Warn     => 'warning',
            self::Error    => 'danger',
            self::Critical => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Info     => 'heroicon-o-information-circle',
            self::Warn     => 'heroicon-o-exclamation-triangle',
            self::Error    => 'heroicon-o-x-circle',
            self::Critical => 'heroicon-o-fire',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
