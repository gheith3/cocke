<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum EmployeeStatus: string implements HasLabel, HasColor
{
    case Active   = 'active';
    case Inactive = 'inactive';
    case OnLeave  = 'on_leave';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active   => 'Active',
            self::Inactive => 'Inactive',
            self::OnLeave  => 'On Leave',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active   => 'success',
            self::Inactive => 'gray',
            self::OnLeave  => 'warning',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
