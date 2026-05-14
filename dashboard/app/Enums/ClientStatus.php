<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum ClientStatus: string implements HasLabel, HasColor
{
    case Active   = 'active';
    case Inactive = 'inactive';
    case Prospect = 'prospect';
    case Churned  = 'churned';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active   => 'Active',
            self::Inactive => 'Inactive',
            self::Prospect => 'Prospect',
            self::Churned  => 'Churned',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active   => 'success',
            self::Inactive => 'gray',
            self::Prospect => 'info',
            self::Churned  => 'danger',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
