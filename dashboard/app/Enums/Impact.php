<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum Impact: string implements HasLabel, HasColor
{
    case Low      = 'low';
    case Medium   = 'medium';
    case High     = 'high';
    case Critical = 'critical';

    public function getLabel(): string
    {
        return match ($this) {
            self::Low      => 'Low',
            self::Medium   => 'Medium',
            self::High     => 'High',
            self::Critical => 'Critical',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Low      => 'gray',
            self::Medium   => 'info',
            self::High     => 'warning',
            self::Critical => 'danger',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
