<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum Priority: string implements HasLabel, HasColor
{
    case Critical = 'critical';
    case High     = 'high';
    case Normal   = 'normal';
    case Low      = 'low';

    public function getLabel(): string
    {
        return match ($this) {
            self::Critical => 'Critical',
            self::High     => 'High',
            self::Normal   => 'Normal',
            self::Low      => 'Low',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Critical => 'danger',
            self::High     => 'warning',
            self::Normal   => 'gray',
            self::Low      => 'info',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
