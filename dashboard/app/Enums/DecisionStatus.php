<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum DecisionStatus: string implements HasLabel, HasColor
{
    case Active     = 'active';
    case Superseded = 'superseded';
    case Reverted   = 'reverted';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active     => 'Active',
            self::Superseded => 'Superseded',
            self::Reverted   => 'Reverted',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active     => 'success',
            self::Superseded => 'warning',
            self::Reverted   => 'danger',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
