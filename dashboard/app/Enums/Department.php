<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum Department: string implements HasLabel, HasColor
{
    case Executive   = 'Executive';
    case Engineering = 'Engineering';
    case Design      = 'Design';
    case Product     = 'Product';
    case QA          = 'QA';
    case DevOps      = 'DevOps';
    case Security    = 'Security';
    case Marketing   = 'Marketing';
    case Support     = 'Support';
    case HR          = 'HR';

    public function getLabel(): string
    {
        return $this->value;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Executive   => 'danger',
            self::Engineering => 'info',
            self::Design      => 'warning',
            self::Product     => 'primary',
            self::QA          => 'success',
            self::DevOps      => 'gray',
            self::Security    => 'danger',
            self::Marketing   => 'warning',
            self::Support     => 'info',
            self::HR          => 'primary',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) $out[$c->value] = $c->getLabel();
        return $out;
    }
}
